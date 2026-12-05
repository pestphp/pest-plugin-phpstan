<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Expectation;

use JsonException;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NullType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;

final class ExpectationJsonTypeResolver
{
    public function resolve(Type $valueType): ?Type
    {
        $constantStrings = $valueType->getConstantStrings();
        if ($constantStrings === []) {
            return null;
        }

        $knownStringType = TypeCombinator::union(...$constantStrings);
        if (! $knownStringType->isSuperTypeOf($valueType)->yes()) {
            return null;
        }

        /** @var list<Type> $decodedTypes */
        $decodedTypes = [];

        foreach ($constantStrings as $constantString) {
            try {
                $decodedTypes[] = ConstantTypeHelper::getTypeFromValue(
                    json_decode($constantString->getValue(), true, 512, JSON_THROW_ON_ERROR),
                );
            } catch (JsonException) {
                return null;
            }
        }

        return TypeCombinator::union(...$decodedTypes);
    }

    public function decodedType(): Type
    {
        return new UnionType([
            new ArrayType(new UnionType([new IntegerType, new StringType]), new MixedType),
            new BooleanType,
            new FloatType,
            new IntegerType,
            new StringType,
            new NullType,
        ]);
    }
}
