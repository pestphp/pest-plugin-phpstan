<?php

declare(strict_types=1);

namespace Pest\PHPStan\Type\Pest;

use FilesystemIterator;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Use_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use UnexpectedValueException;

final class PestFileDiscoverer
{
    private readonly Parser $parser;

    /** @var list<string>|null Memoized result of discoverPestFiles() */
    private ?array $discoveredPestFiles = null;

    /**
     * @param  string[]  $scanPaths  PHPStan's configured analysis paths
     * @param  string[]|null  $configPaths  Explicit paths for Pest.php discovery, or null to use analysis paths and the project root
     * @param  string  $tmpDir  PHPStan's temporary directory, which default discovery does not descend into
     */
    public function __construct(
        private readonly array $scanPaths,
        private readonly string $rootDir = '',
        private readonly ?array $configPaths = null,
        private readonly string $tmpDir = '',
    ) {
        $this->parser = (new ParserFactory)->createForNewestSupportedVersion();
    }

    /**
     * @return string[]
     */
    public function discoverPestFiles(): array
    {
        if ($this->discoveredPestFiles !== null) {
            return $this->discoveredPestFiles;
        }

        $files = [];

        $scanPaths = $this->configPaths ?? $this->scanPaths;

        if ($this->configPaths === null && $this->rootDir !== '') {
            $scanPaths[] = $this->rootDir;
        }

        $skippedDirectories = [];
        $tmpDir = $this->configPaths !== null || $this->tmpDir === '' ? false : realpath($this->tmpDir);

        if ($tmpDir !== false) {
            $skippedDirectories[$tmpDir] = true;
        }

        $searchedDirectories = [];

        foreach ($scanPaths as $scanPath) {
            $realPath = realpath($scanPath);
            if ($realPath === false) {
                continue;
            }

            $dir = is_file($realPath) ? dirname($realPath) : $realPath;

            if (isset($searchedDirectories[$dir])) {
                continue;
            }

            $this->findPestFilesInDirectory($dir, $files, $skippedDirectories);
            $this->findPestFilesInAncestors($dir, $files);

            $searchedDirectories[$dir] = true;
            $skippedDirectories[$dir] = true;
        }

        return $this->discoveredPestFiles = array_values(array_unique($files));
    }

    /**
     * @return array{Node[], array<string, string>}|null
     */
    public function parseFile(string $filePath): ?array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return null;
        }

        try {
            $stmts = $this->parser->parse($content);
        } catch (Error) {
            return null;
        }

        if ($stmts === null) {
            return null;
        }

        $traverser = new NodeTraverser;
        $traverser->addVisitor(new NameResolver);

        $stmts = $traverser->traverse($stmts);
        $useMap = $this->extractUseMap($stmts);

        return [$stmts, $useMap];
    }

    public function normalizePath(string $path): string
    {
        $realPath = realpath($path);
        if ($realPath !== false) {
            return str_replace('\\', '/', $realPath);
        }

        return str_replace('\\', '/', $path);
    }

    public function relativeToRootDir(string $path): string
    {
        $normalizedPath = $this->normalizePath($path);

        if ($this->rootDir === '') {
            return $normalizedPath;
        }

        $normalizedRootDir = mb_rtrim($this->normalizePath($this->rootDir), '/').'/';

        if (! str_starts_with($normalizedPath, $normalizedRootDir)) {
            return $normalizedPath;
        }

        return mb_substr($normalizedPath, mb_strlen($normalizedRootDir));
    }

    /**
     * @param  string[]  $files
     * @return array<string, string>
     */
    public function sortByRelativePath(array $files): array
    {
        $sorted = [];

        foreach ($files as $file) {
            $sorted[$this->relativeToRootDir($file)] = $file;
        }

        ksort($sorted, SORT_STRING);

        return $sorted;
    }

    public function isPestConfigFile(string $filePath): bool
    {
        $normalizedFile = $this->normalizePath($filePath);

        return array_any($this->discoverPestFiles(), fn (string $pestFile): bool => $this->normalizePath($pestFile) === $normalizedFile);
    }

    public function discoverTestDirectory(string $testFilePath): ?string
    {
        $normalizedTestFile = $this->normalizePath($testFilePath);
        $candidates = [];

        foreach ($this->discoverPestFiles() as $pestFile) {
            $directory = dirname($this->normalizePath($pestFile));

            if ($this->containsFile($directory, $normalizedTestFile)) {
                $candidates[] = $directory;
            }
        }

        $configuredRoots = $this->configPaths ?? $this->scanPaths;

        $matchingConfiguredRoots = [];

        foreach ($configuredRoots as $configuredRoot) {
            $realPath = realpath($configuredRoot);

            if ($realPath === false) {
                continue;
            }

            $directory = is_file($realPath) ? dirname($realPath) : $realPath;
            $directory = $this->normalizePath($directory);

            if ($this->containsFile($directory, $normalizedTestFile) && is_file($directory.DIRECTORY_SEPARATOR.'Pest.php')) {
                $matchingConfiguredRoots[] = $directory;
            }
        }

        $matchingConfiguredRoots = array_values(array_unique($matchingConfiguredRoots));

        if (count($matchingConfiguredRoots) === 1) {
            return $matchingConfiguredRoots[0];
        }

        $testDirectories = array_values(array_unique(array_filter(
            $candidates,
            static fn (string $directory): bool => basename($directory) === 'tests',
        )));

        if (count($testDirectories) === 1) {
            return $testDirectories[0];
        }

        if ($this->configPaths === null && $this->rootDir !== '') {
            $configuredRoots[] = $this->rootDir.DIRECTORY_SEPARATOR.'tests';
        }

        foreach ($configuredRoots as $configuredRoot) {
            $realPath = realpath($configuredRoot);

            if ($realPath === false) {
                continue;
            }

            $directory = is_file($realPath) ? dirname($realPath) : $realPath;
            $directory = $this->normalizePath($directory);

            if (basename($directory) === 'tests' && $this->containsFile($directory, $normalizedTestFile)) {
                $candidates[] = $directory;
            }
        }

        $candidates = array_values(array_unique($candidates));

        if (count($candidates) > 1) {
            $shortestPathLength = min(array_map(strlen(...), $candidates));
            $outermostCandidates = array_values(array_filter(
                $candidates,
                static fn (string $candidate): bool => mb_strlen($candidate) === $shortestPathLength,
            ));

            if (count($outermostCandidates) === 1 && basename($outermostCandidates[0]) !== basename($this->rootDir)) {
                return $outermostCandidates[0];
            }
        }

        return count($candidates) === 1 ? $candidates[0] : null;
    }

    /**
     * @return list<string>
     */
    public function discoverDatasetFiles(): array
    {
        $directories = array_map(
            fn (string $pestFile): string => dirname($this->normalizePath($pestFile)),
            $this->discoverPestFiles(),
        );
        $files = [];

        foreach (array_values(array_unique($directories)) as $directory) {
            $pestFile = $directory.DIRECTORY_SEPARATOR.'Pest.php';

            if (is_file($pestFile)) {
                $files[] = $this->normalizePath($pestFile);
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                    RecursiveIteratorIterator::CATCH_GET_CHILD,
                );
            } catch (UnexpectedValueException) {
                continue;
            }

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $filePath = $this->normalizePath($file->getPathname());
                $relativePath = mb_ltrim(mb_substr($filePath, mb_strlen($this->normalizePath($directory))), '/');
                $inDatasetsDirectory = in_array('Datasets', explode('/', dirname($relativePath)), true);

                if (basename($filePath) === 'Datasets.php' || $inDatasetsDirectory) {
                    $files[] = $filePath;
                }
            }
        }

        sort($files);

        return array_values(array_unique($files));
    }

    public function isMethodNamed(MethodCall $methodCall, string $name): bool
    {
        return $methodCall->name instanceof Identifier && $methodCall->name->toString() === $name;
    }

    /**
     * @param  string[]  $results
     * @param  array<string, true>  $skippedDirectories
     */
    private function findPestFilesInDirectory(string $directory, array &$results, array $skippedDirectories = []): void
    {
        try {
            $directoryIterator = new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS);
            $filterIterator = new RecursiveCallbackFilterIterator(
                $directoryIterator,
                static fn (SplFileInfo $current, string $key, RecursiveDirectoryIterator $iterator): bool => ! $current->isDir()
                    || (! in_array($current->getFilename(), ['vendor', 'node_modules', '.git'], true) && ! isset($skippedDirectories[$current->getPathname()])),
            );
            $iterator = new RecursiveIteratorIterator($filterIterator, RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
        } catch (UnexpectedValueException) {
            return;
        }

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getFilename() !== 'Pest.php') {
                continue;
            }

            if (! $file->isFile()) {
                continue;
            }

            $realPath = realpath($file->getPathname());
            if ($realPath !== false) {
                $results[] = $realPath;
            }
        }
    }

    /**
     * @param  string[]  $results
     */
    private function findPestFilesInAncestors(string $directory, array &$results): void
    {
        $current = $directory;

        while (! $this->isProjectRoot($current)) {
            $parent = dirname($current);

            if ($parent === $current) {
                break;
            }

            $current = $parent;
            $candidate = $current.DIRECTORY_SEPARATOR.'Pest.php';

            if (is_file($candidate)) {
                $realPath = realpath($candidate);
                if ($realPath !== false) {
                    $results[] = $realPath;
                }
            }
        }
    }

    private function isProjectRoot(string $directory): bool
    {
        return is_file($directory.DIRECTORY_SEPARATOR.'composer.json')
            || is_dir($directory.DIRECTORY_SEPARATOR.'.git');
    }

    private function containsFile(string $directory, string $filePath): bool
    {
        return str_starts_with($filePath, mb_rtrim($directory, '/').'/');
    }

    /**
     * @param  Node[]  $stmts
     * @return array<string, string>
     */
    private function extractUseMap(array $stmts): array
    {
        $useMap = [];

        foreach ($stmts as $stmt) {
            if ($stmt instanceof Use_) {
                foreach ($stmt->uses as $use) {
                    $alias = $use->alias->name ?? $use->name->getLast();
                    $useMap[$alias] = $use->name->toString();
                }
            }

            if ($stmt instanceof Namespace_) {
                foreach ($stmt->stmts as $namespacedStmt) {
                    if ($namespacedStmt instanceof Use_) {
                        foreach ($namespacedStmt->uses as $use) {
                            $alias = $use->alias->name ?? $use->name->getLast();
                            $useMap[$alias] = $use->name->toString();
                        }
                    }
                }
            }
        }

        return $useMap;
    }
}
