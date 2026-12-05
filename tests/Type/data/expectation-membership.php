<?php

declare(strict_types=1);

namespace Tests\Type\Data\Membership;

use stdClass;

use function PHPStan\Testing\assertType;

/** @param 1|2|'1'|'2' $value */
function assertions(int|string $value): void
{
    assertType("1|'2'", expect($value)->toBeIn([1, '2'])->value);
    assertType("1|'2'", expect($value)->toBeIn(message: 'custom message', values: [1, '2'])->value);
    assertType("1|2|'1'|'2'", expect($value)->not->toBeIn([1, '2'])->value);
    assertType("1|2|'1'|'2'", expect($value)->toBeIn([])->value);
    assertType("1|2|'1'|'2'", expect($value)->toBeIn(...[[1, '2']])->value);
    assertType("1|2|'1'|'2'", expect($value)->toBeIn([1, new stdClass])->value);
    assertType("1|2|'1'|'2'", expect($value)->toBeIn([1, ...[2]])->value);
}

/** @param 1|2 $value */
function variableArrays(int $value, bool $condition): void
{
    $values = $condition ? [1] : [2];
    assertType('1|2', expect($value)->toBeIn($values)->value);
}

function nullableMembership(?bool $value): void
{
    assertType('true|null', expect($value)->toBeIn([null, true])->value);
}
