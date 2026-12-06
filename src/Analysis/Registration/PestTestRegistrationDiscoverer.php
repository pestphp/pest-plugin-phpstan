<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Nop;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;

final readonly class PestTestRegistrationDiscoverer
{
    public function __construct(
        private PestFileDiscoverer $fileDiscoverer,
    ) {}

    public function discover(string $filePath): PestTestRegistrationDiscoveryResult
    {
        $parsedFile = $this->fileDiscoverer->parseFile($filePath);

        if ($parsedFile === null) {
            return new PestTestRegistrationDiscoveryResult(
                [PestTestRegistration::unknown($this->fileDiscoverer->normalizePath($filePath), 1)],
                PestTestRegistrationCompleteness::Incomplete,
            );
        }

        [$statements] = $parsedFile;

        return $this->discoverNodes($statements, $filePath);
    }

    /**
     * @param  Node[]  $statements
     */
    public function discoverNodes(array $statements, string $filePath): PestTestRegistrationDiscoveryResult
    {
        $registrations = [];
        $isComplete = true;

        $this->discoverStatements($statements, $filePath, [], [], false, false, $this->importedFunctionNames($statements), $this->declaredFunctionNames($statements), $registrations, $isComplete);

        return new PestTestRegistrationDiscoveryResult(
            $registrations,
            $isComplete ? PestTestRegistrationCompleteness::Complete : PestTestRegistrationCompleteness::Incomplete,
        );
    }

    /**
     * @param  Node[]  $statements
     * @param  list<string>  $describePath
     * @param  list<PestDatasetReference>  $inheritedDatasetReferences
     * @param  list<string>  $importedFunctionNames
     * @param  list<string>  $declaredFunctionNames
     * @param  list<PestTestRegistration>  $registrations
     */
    private function discoverStatements(
        array $statements,
        string $filePath,
        array $describePath,
        array $inheritedDatasetReferences,
        bool $inheritedHasDatasetProvider,
        bool $inNamespace,
        array $importedFunctionNames,
        array $declaredFunctionNames,
        array &$registrations,
        bool &$isComplete,
    ): void {
        $hookDatasetReferences = [];
        $hookHasDatasetProvider = false;

        foreach ($statements as $statement) {
            if ($statement instanceof Namespace_) {
                $this->discoverStatements($statement->stmts, $filePath, $describePath, [], false, $statement->name instanceof Name, $this->importedFunctionNames($statement->stmts), $this->declaredFunctionNames($statement->stmts), $registrations, $isComplete);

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

            if (! $statement instanceof Expression) {
                $this->markUnknown($filePath, $statement, $registrations, $isComplete);

                continue;
            }

            $call = $this->rootFunctionCall($statement->expr);
            $functionName = $call instanceof FuncCall ? $this->pestFunctionName($call, $inNamespace, $importedFunctionNames, $declaredFunctionNames) : null;

            if (! $call instanceof FuncCall || $call->isFirstClassCallable() || $functionName === null) {
                if ($call instanceof FuncCall && $this->isPestLikeFunctionName($call)) {
                    $this->markUnknown($filePath, $call, $registrations, $isComplete);
                } else {
                    $this->markUnknown($filePath, $statement, $registrations, $isComplete);
                }

                continue;
            }

            if ($functionName === 'describe') {
                $description = $this->literalArgument($call, 0);
                $closure = $this->closureArgument($call, 1);

                if ($description === null || ! $closure instanceof Closure) {
                    $this->markUnknown($filePath, $call, $registrations, $isComplete);

                    continue;
                }

                $this->discoverStatements(
                    $closure->stmts,
                    $filePath,
                    [...$describePath, $description],
                    [...$inheritedDatasetReferences, ...$hookDatasetReferences, ...$this->datasetReferences($statement->expr)],
                    $inheritedHasDatasetProvider || $hookHasDatasetProvider || $this->hasDatasetProvider($statement->expr),
                    $inNamespace,
                    $importedFunctionNames,
                    $declaredFunctionNames,
                    $registrations,
                    $isComplete,
                );

                continue;
            }

            if ($functionName === 'beforeeach') {
                array_push($hookDatasetReferences, ...$this->datasetReferences($statement->expr));
                $hookHasDatasetProvider = $hookHasDatasetProvider || $this->hasDatasetProvider($statement->expr);

                continue;
            }

            if (in_array($functionName, ['afterall', 'aftereach', 'beforeall', 'dataset', 'uses', 'pest'], true)) {
                continue;
            }

            if (! in_array($functionName, ['test', 'it', 'todo'], true)) {
                $this->markUnknown($filePath, $call, $registrations, $isComplete);

                continue;
            }

            $description = $this->literalArgument($call, 0);

            if ($description === null) {
                $this->markUnknown($filePath, $call, $registrations, $isComplete);

                continue;
            }

            if ($functionName === 'it') {
                $description = 'it '.$description;
            }

            $registrations[] = PestTestRegistration::known(
                $this->fileDiscoverer->normalizePath($filePath),
                $this->qualifyDescription($describePath, $description),
                $call->getStartLine(),
                [...$inheritedDatasetReferences, ...$hookDatasetReferences, ...$this->datasetReferences($statement->expr)],
                $this->dependencyReferences($statement->expr, $describePath),
                $inheritedHasDatasetProvider || $hookHasDatasetProvider || $this->hasDatasetProvider($statement->expr),
            );
        }
    }

    private function rootFunctionCall(Expr $expression): ?FuncCall
    {
        while ($expression instanceof MethodCall) {
            $expression = $expression->var;
        }

        return $expression instanceof FuncCall ? $expression : null;
    }

    /**
     * @param  list<string>  $importedFunctionNames
     * @param  list<string>  $declaredFunctionNames
     */
    private function pestFunctionName(FuncCall $call, bool $inNamespace, array $importedFunctionNames, array $declaredFunctionNames): ?string
    {
        if (! $call->name instanceof Name || (! $call->name->isUnqualified() && ! $call->name->isFullyQualified())) {
            return null;
        }

        $name = mb_strtolower($call->name->toString());

        if ($inNamespace && ! $call->name->isFullyQualified()) {
            return null;
        }

        if (! $call->name->isFullyQualified() && in_array($name, $importedFunctionNames, true)) {
            return null;
        }

        if (in_array($name, $declaredFunctionNames, true) && (! $inNamespace || ! $call->name->isFullyQualified())) {
            return null;
        }

        return in_array($name, ['afterall', 'aftereach', 'beforeall', 'beforeeach', 'dataset', 'describe', 'it', 'pest', 'test', 'todo', 'uses'], true) ? $name : null;
    }

    /**
     * @return list<PestDatasetReference>
     */
    private function datasetReferences(Expr $expression): array
    {
        $references = [];

        while ($expression instanceof MethodCall) {
            if ($expression->name instanceof Identifier && $expression->name->toString() === 'with') {
                foreach ($expression->args as $argument) {
                    if (! $argument instanceof Arg) {
                        continue;
                    }

                    if ($argument->unpack) {
                        continue;
                    }

                    if (! $argument->value instanceof String_) {
                        continue;
                    }

                    $references[] = new PestDatasetReference($argument->value->value, $argument->value->getStartLine());
                }
            }

            $expression = $expression->var;
        }

        return $references;
    }

    /**
     * @param  list<string>  $describePath
     * @return list<PestTestDependencyReference>
     */
    private function dependencyReferences(Expr $expression, array $describePath): array
    {
        $references = [];

        while ($expression instanceof MethodCall) {
            if ($expression->name instanceof Identifier && mb_strtolower($expression->name->toString()) === 'depends') {
                foreach ($expression->args as $argument) {
                    if (! $argument instanceof Arg) {
                        continue;
                    }

                    if ($argument->unpack) {
                        continue;
                    }

                    if (! $argument->value instanceof String_) {
                        continue;
                    }

                    $references[] = new PestTestDependencyReference(
                        $this->qualifyDescription($describePath, $argument->value->value),
                        $argument->value->getStartLine(),
                    );
                }
            }

            $expression = $expression->var;
        }

        return $references;
    }

    private function hasDatasetProvider(Expr $expression): bool
    {
        while ($expression instanceof MethodCall) {
            if ($expression->name instanceof Identifier && mb_strtolower($expression->name->toString()) === 'with' && ! $expression->isFirstClassCallable()) {
                return true;
            }

            $expression = $expression->var;
        }

        return false;
    }

    private function isPestLikeFunctionName(FuncCall $call): bool
    {
        return $call->name instanceof Name && in_array(mb_strtolower($call->name->toString()), ['describe', 'it', 'test', 'todo'], true);
    }

    private function literalArgument(FuncCall $call, int $index): ?string
    {
        $argument = $call->getArgs()[$index] ?? null;

        if ($argument === null || $argument->name !== null || ! $argument->value instanceof String_) {
            return null;
        }

        return $argument->value->value;
    }

    private function closureArgument(FuncCall $call, int $index): ?Closure
    {
        $argument = $call->getArgs()[$index] ?? null;

        if ($argument === null || $argument->name !== null || ! $argument->value instanceof Closure) {
            return null;
        }

        return $argument->value;
    }

    /**
     * @param  list<string>  $describePath
     */
    private function qualifyDescription(array $describePath, string $description): string
    {
        return sprintf(str_repeat('`%s` → ', count($describePath)).'%s', ...[...$describePath, $description]);
    }

    /**
     * @param  list<PestTestRegistration>  $registrations
     */
    private function markUnknown(string $filePath, Node $node, array &$registrations, bool &$isComplete): void
    {
        $isComplete = false;
        $registrations[] = PestTestRegistration::unknown(
            $this->fileDiscoverer->normalizePath($filePath),
            $node->getStartLine(),
        );
    }

    /**
     * @param  Node[]  $statements
     * @return list<string>
     */
    private function importedFunctionNames(array $statements): array
    {
        $names = [];

        foreach ($statements as $statement) {
            if ($statement instanceof Use_ || $statement instanceof GroupUse) {
                foreach ($this->functionUseItems($statement) as $use) {
                    $names[] = mb_strtolower($use->alias?->toString() ?? $use->name->getLast());
                }
            }
        }

        return $names;
    }

    /**
     * @param  Node[]  $statements
     * @return list<string>
     */
    private function declaredFunctionNames(array $statements): array
    {
        $names = [];

        foreach ((new NodeFinder)->findInstanceOf($statements, Function_::class) as $function) {
            $names[] = mb_strtolower($function->name->toString());
        }

        return $names;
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
