<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

use FilesystemIterator;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use UnexpectedValueException;

final class PestDatasetDiscoverer
{
    /** @var array<string, list<string>> */
    private array $sourceFilesByDirectory = [];

    /** @var array<string, bool> */
    private array $directoryCompleteness = [];

    /** @var array<string, array<string, array{definitions: list<PestDatasetDefinition>, complete: bool}>> */
    private array $sourceCache = [];

    public function __construct(
        private readonly PestFileDiscoverer $fileDiscoverer,
    ) {}

    public function discover(string $testFilePath): PestDatasetDiscoveryResult
    {
        $testFile = $this->fileDiscoverer->normalizePath($testFilePath);
        $testDirectory = $this->fileDiscoverer->discoverTestDirectory($testFilePath);

        if ($testDirectory === null) {
            return new PestDatasetDiscoveryResult([], false);
        }

        $complete = true;
        $definitions = [];

        foreach ($this->sourceFiles($testDirectory, $testFile, $complete) as $sourceFile) {
            $source = $this->discoverSource($sourceFile, $testDirectory);
            $complete = $complete && $source['complete'];

            array_push($definitions, ...$source['definitions']);
        }

        usort($definitions, static function (PestDatasetDefinition $left, PestDatasetDefinition $right): int {
            $leftIsPestConfig = basename($left->filePath) === 'Pest.php';
            $rightIsPestConfig = basename($right->filePath) === 'Pest.php';

            if ($leftIsPestConfig !== $rightIsPestConfig) {
                return $leftIsPestConfig ? -1 : 1;
            }

            return [$left->filePath, $left->line] <=> [$right->filePath, $right->line];
        });

        $seen = [];
        $duplicateDefinitions = [];

        foreach ($definitions as $definition) {
            $key = $definition->scope.'>>'.$definition->name;

            if (isset($seen[$key])) {
                $duplicateDefinitions[] = $definition;
            }

            $seen[$key] = true;
        }

        return new PestDatasetDiscoveryResult($definitions, $complete, $duplicateDefinitions);
    }

    /**
     * @return list<string>
     */
    private function sourceFiles(string $testDirectory, string $testFile, bool &$complete): array
    {
        if (! isset($this->sourceFilesByDirectory[$testDirectory])) {
            $files = [];
            $complete = true;

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($testDirectory, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                    RecursiveIteratorIterator::CATCH_GET_CHILD,
                );

                /** @var SplFileInfo $file */
                foreach ($iterator as $file) {
                    if (! $file->isFile()) {
                        continue;
                    }

                    if ($file->getExtension() !== 'php') {
                        continue;
                    }

                    $realPath = realpath($file->getPathname());

                    if ($realPath !== false) {
                        $files[] = $this->fileDiscoverer->normalizePath($realPath);
                    }
                }
            } catch (UnexpectedValueException) {
                $complete = false;
            }

            $this->sourceFilesByDirectory[$testDirectory] = array_values(array_unique($files));
            $this->directoryCompleteness[$testDirectory] = $complete;
        }

        $sourceFiles = [];
        $complete = $this->directoryCompleteness[$testDirectory];

        foreach ($this->sourceFilesByDirectory[$testDirectory] as $sourceFile) {
            $scope = $this->scope($sourceFile, $testDirectory);

            if ($sourceFile === $testFile || $sourceFile === $testDirectory.'/Pest.php' || $this->isDatasetFile($sourceFile, $testDirectory)) {
                if (str_starts_with($testFile, $scope)) {
                    $sourceFiles[] = $sourceFile;
                }

                continue;
            }

            if (str_starts_with($testFile, $sourceFile)) {
                $sourceFiles[] = $sourceFile;
            }
        }

        if (! in_array($testFile, $sourceFiles, true) && is_file($testFile)) {
            $sourceFiles[] = $testFile;
        }

        return array_values(array_unique($sourceFiles));
    }

    /**
     * @return array{definitions: list<PestDatasetDefinition>, complete: bool}
     */
    private function discoverSource(string $sourceFile, string $testDirectory): array
    {
        if (isset($this->sourceCache[$testDirectory][$sourceFile])) {
            return $this->sourceCache[$testDirectory][$sourceFile];
        }

        $parsed = $this->fileDiscoverer->parseFile($sourceFile);

        if ($parsed === null) {
            return $this->sourceCache[$testDirectory][$sourceFile] = ['definitions' => [], 'complete' => false];
        }

        [$statements] = $parsed;
        $definitions = [];
        $complete = ! $this->hasDatasetFunctionShadow($statements);

        $this->discoverStatements($statements, $sourceFile, $testDirectory, false, $definitions, $complete);

        return $this->sourceCache[$testDirectory][$sourceFile] = [
            'definitions' => $definitions,
            'complete' => $complete,
        ];
    }

    /**
     * @param  Node[]  $statements
     * @param  list<PestDatasetDefinition>  $definitions
     */
    private function discoverStatements(
        array $statements,
        string $sourceFile,
        string $testDirectory,
        bool $inNamespace,
        array &$definitions,
        bool &$complete,
    ): void {
        foreach ($statements as $statement) {
            if ($statement instanceof Namespace_) {
                $this->discoverStatements($statement->stmts, $sourceFile, $testDirectory, $statement->name instanceof Name, $definitions, $complete);

                continue;
            }

            if ($statement instanceof Nop) {
                continue;
            }

            if ($statement instanceof Declare_) {
                continue;
            }

            if ($statement instanceof Use_) {
                continue;
            }

            if ($statement instanceof GroupUse) {
                continue;
            }

            if ($statement instanceof Function_) {
                continue;
            }

            if ($statement instanceof ClassLike) {
                continue;
            }

            if (! $statement instanceof Expression) {
                $complete = false;

                continue;
            }

            $call = $this->rootFunctionCall($statement->expr);
            if ($call instanceof FuncCall && $call->isFirstClassCallable()) {
                $complete = false;

                continue;
            }

            $functionName = $call instanceof FuncCall ? $this->functionName($call, $inNamespace) : null;

            if ($functionName === 'dataset') {
                $name = $call->getArgs()[0] ?? null;

                if ($name === null || $name->name !== null || ! $name->value instanceof String_) {
                    $complete = false;

                    continue;
                }

                $definitions[] = new PestDatasetDefinition(
                    $name->value->value,
                    $this->scope($sourceFile, $testDirectory),
                    $sourceFile,
                    $call->getStartLine(),
                );

                continue;
            }

            if ($functionName === 'describe') {
                $closure = $call->getArgs()[1] ?? null;

                if ($closure === null || $closure->name !== null || ! $closure->value instanceof Closure) {
                    $complete = false;

                    continue;
                }

                $this->discoverStatements($closure->value->stmts, $sourceFile, $testDirectory, $inNamespace, $definitions, $complete);

                continue;
            }

            if (in_array($functionName, ['afterall', 'aftereach', 'beforeall', 'beforeeach', 'it', 'pest', 'test', 'todo', 'uses'], true)) {
                continue;
            }

            if ($functionName === 'error_reporting') {
                continue;
            }

            $complete = false;
        }
    }

    private function rootFunctionCall(Expr $expression): ?FuncCall
    {
        while ($expression instanceof MethodCall) {
            $expression = $expression->var;
        }

        return $expression instanceof FuncCall ? $expression : null;
    }

    private function functionName(FuncCall $call, bool $inNamespace): ?string
    {
        if (! $call->name instanceof Name || (! $call->name->isUnqualified() && ! $call->name->isFullyQualified())) {
            return null;
        }

        if ($inNamespace && ! $call->name->isFullyQualified()) {
            return null;
        }

        $name = mb_strtolower($call->name->toString());

        return in_array($name, ['afterall', 'aftereach', 'beforeall', 'beforeeach', 'dataset', 'describe', 'error_reporting', 'it', 'pest', 'test', 'todo', 'uses'], true)
            ? $name
            : null;
    }

    private function isDatasetFile(string $filePath, string $testDirectory): bool
    {
        $relative = mb_ltrim(mb_substr($filePath, mb_strlen($testDirectory)), '/');

        return basename($filePath) === 'Datasets.php' || in_array('Datasets', explode('/', dirname($relative)), true);
    }

    private function scope(string $filePath, string $testDirectory): string
    {
        $relative = mb_ltrim(mb_substr($filePath, mb_strlen($testDirectory)), '/');
        $directorySegments = explode('/', dirname($relative));

        if (in_array('Datasets', $directorySegments, true)) {
            $scopeSegments = [];

            foreach ($directorySegments as $segment) {
                if ($segment === 'Datasets') {
                    break;
                }

                if ($segment !== '.') {
                    $scopeSegments[] = $segment;
                }
            }

            return $scopeSegments === []
                ? $testDirectory
                : $testDirectory.'/'.implode('/', $scopeSegments);
        }

        if ($filePath === $testDirectory.'/Pest.php' || basename($filePath) === 'Datasets.php') {
            return dirname($filePath);
        }

        return $filePath;
    }

    /**
     * @param  Node[]  $statements
     */
    private function hasDatasetFunctionShadow(array $statements): bool
    {
        foreach ($statements as $statement) {
            if ($statement instanceof Use_ || $statement instanceof GroupUse) {
                foreach ($this->functionUseItems($statement) as $use) {
                    if (mb_strtolower($use->alias?->toString() ?? $use->name->getLast()) === 'dataset') {
                        return true;
                    }
                }
            }

            if ($statement instanceof Namespace_ && $this->hasDatasetFunctionShadow($statement->stmts)) {
                return true;
            }
        }

        return array_any((new NodeFinder)->findInstanceOf($statements, Function_::class), fn (Function_ $function): bool => mb_strtolower($function->name->toString()) === 'dataset');
    }

    /**
     * @return array<UseItem>
     */
    private function functionUseItems(Use_|GroupUse $statement): array
    {
        if ($statement instanceof Use_ && $statement->type === Use_::TYPE_FUNCTION) {
            return $statement->uses;
        }

        $isFunctionGroup = $statement instanceof GroupUse && $statement->type === Use_::TYPE_FUNCTION;
        $uses = [];

        foreach ($statement->uses as $use) {
            if ($use->type === Use_::TYPE_FUNCTION || $isFunctionGroup) {
                $uses[] = $use;
            }
        }

        return $uses;
    }
}
