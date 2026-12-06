<?php

declare(strict_types=1);

namespace Pest\PHPStan\Type\Pest;

use Pest\Expectation;
use Pest\Mixins\Expectation as MixinsExpectation;
use Pest\PHPStan\Analysis\Expectation\ExpectationJsonTypeResolver;
use Pest\PHPStan\Analysis\Expectation\ExpectationMatcherRegistry;
use Pest\PHPStan\Analysis\Expectation\ExpectationTypeNarrower;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;

final class ExpectationMethodReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private readonly ExpectationMatcherRegistry $matcherRegistry,
        private readonly ExpectationTypeNarrower $typeNarrower,
        private readonly ExpectationJsonTypeResolver $jsonTypeResolver,
    ) {}

    public function getClass(): string
    {
        return Expectation::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        if ($methodReflection->getDeclaringClass()->getName() === MixinsExpectation::class) {
            return true;
        }

        return $methodReflection->getName() === 'json' && $methodReflection->getDeclaringClass()->getName() === Expectation::class;
    }

    public function getTypeFromMethodCall(
        MethodReflection $methodReflection,
        MethodCall $methodCall,
        Scope $scope
    ): Type {
        $methodName = $methodReflection->getName();

        $valueType = $scope->getType($methodCall->var)
            ->getTemplateType(Expectation::class, 'TValue');

        if ($methodName === 'json') {
            return new GenericObjectType(
                Expectation::class,
                [$this->jsonTypeResolver->resolve($valueType) ?? $this->jsonTypeResolver->decodedType()],
            );
        }

        $assertedType = $this->matcherRegistry->assertedTypeFor($methodName, $methodCall, $scope);
        if ($assertedType instanceof Type) {
            return new GenericObjectType(
                Expectation::class,
                [$this->typeNarrower->narrow($valueType, $assertedType)],
            );
        }

        return new GenericObjectType(Expectation::class, [$valueType]);
    }
}
