<?php

declare(strict_types=1);

namespace Pest\PHPStan\Rules;

use Pest\PendingCalls\TestCall;
use Pest\PHPStan\Diagnostics\PestDiagnosticIdentifiers;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\IntegerRangeType;
use PHPStan\Type\ObjectType;

/**
 * @implements Rule<MethodCall>
 */
final class FlakyWithInvalidValueRule implements Rule
{
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier || mb_strtolower($node->name->name) !== 'flaky' || $node->isFirstClassCallable()) {
            return [];
        }

        if (! new ObjectType(TestCall::class)->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        $args = $node->getArgs();
        if (count($args) !== 1 || $args[0]->unpack || ($args[0]->name !== null && $args[0]->name->name !== 'tries')) {
            return [];
        }

        $tries = $scope->getType($args[0]->value);
        if (! IntegerRangeType::fromInterval(null, 0)->isSuperTypeOf($tries)->yes() || ! $tries->isInteger()->yes()) {
            return [];
        }

        $message = $tries instanceof ConstantIntegerType
            ? sprintf('flaky() requires a value greater than 0, got %d.', $tries->getValue())
            : 'flaky() requires a value greater than 0.';

        return [RuleErrorBuilder::message($message)
            ->identifier(PestDiagnosticIdentifiers::FLAKY_INVALID_VALUE)
            ->build()];
    }
}
