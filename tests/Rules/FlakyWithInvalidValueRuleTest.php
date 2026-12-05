<?php

declare(strict_types=1);

namespace Tests\Rules;

use Pest\PHPStan\Rules\FlakyWithInvalidValueRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    RuleTestCase::$rule = new FlakyWithInvalidValueRule;
    RuleTestCase::$additionalConfigFiles = [
        __DIR__.'/../extension.neon',
    ];
});

test('flaky reports only definitely invalid explicit retry counts on Pest tests', function (): void {
    $this->analyse([
        __DIR__.'/data/flaky-invalid-value.php',
    ], [
        ['flaky() requires a value greater than 0, got 0.', 7],
        ['flaky() requires a value greater than 0, got -1.', 8],
        ['flaky() requires a value greater than 0.', 19],
    ]);
});
