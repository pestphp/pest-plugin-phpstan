<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PHPStan\Diagnostics\PestDiagnosticIdentifiers;
use Pest\PHPStan\PestFunctionDetector;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class DuplicateTestDescriptionRule implements Rule
{
    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        $seen = [];

        foreach ($this->testCalls($node->getNodes()) as $test) {
            $call = $test['call'];
            $description = PestFunctionDetector::extractDescription($call);
            if ($description === null) {
                continue;
            }

            if ($call->name instanceof Name && $call->name->toString() === 'it') {
                $description = 'it '.$description;
            }

            if ($test['describeDescriptions'] !== []) {
                $description = '`'.implode('` → `', $test['describeDescriptions']).'` → '.$description;
            }

            if (isset($seen[$description])) {
                $errors[] = RuleErrorBuilder::message(
                    sprintf("A test with the description '%s' already exists in this file.", $description)
                )
                    ->identifier(PestDiagnosticIdentifiers::TEST_DUPLICATE_DESCRIPTION)
                    ->line($call->getStartLine())
                    ->build();

                continue;
            }

            $seen[$description] = true;
        }

        return $errors;
    }

    /**
     * @param  Node[]  $nodes
     * @param  list<string>  $describeDescriptions
     * @return list<array{call: FuncCall, describeDescriptions: list<string>}>
     */
    private function testCalls(array $nodes, array $describeDescriptions = []): array
    {
        $calls = [];

        foreach ($nodes as $node) {
            if ($node instanceof Namespace_) {
                array_push($calls, ...$this->testCalls($node->stmts, $describeDescriptions));

                continue;
            }

            if (! $node instanceof Expression) {
                continue;
            }

            $call = $this->rootFuncCall($node->expr);
            if (! $call instanceof FuncCall || $call->isFirstClassCallable()) {
                continue;
            }

            if (PestFunctionDetector::isDescribeFunction($call)) {
                $description = $this->describeDescription($call);
                $closure = PestFunctionDetector::extractClosure($call);
                if ($description === null || ! $closure instanceof Closure) {
                    continue;
                }

                array_push($calls, ...$this->testCalls($closure->stmts, [...$describeDescriptions, $description]));

                continue;
            }

            if (PestFunctionDetector::isTestFunction($call)) {
                $calls[] = [
                    'call' => $call,
                    'describeDescriptions' => $describeDescriptions,
                ];
            }
        }

        return $calls;
    }

    private function describeDescription(FuncCall $call): ?string
    {
        $argument = $call->getArgs()[0] ?? null;
        if ($argument === null || ! $argument->value instanceof String_) {
            return null;
        }

        return $argument->value->value;
    }

    private function rootFuncCall(Expr $expr): ?FuncCall
    {
        while ($expr instanceof MethodCall) {
            $expr = $expr->var;
        }

        return $expr instanceof FuncCall ? $expr : null;
    }
}
