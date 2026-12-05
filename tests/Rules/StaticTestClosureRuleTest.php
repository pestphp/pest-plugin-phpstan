<?php

declare(strict_types=1);

namespace Tests\Rules;

use Pest\PHPStan\Rules\StaticTestClosureRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    require_once __DIR__.'/data/static-test-closure-local-functions.php';

    RuleTestCase::$additionalConfigFiles = [
        __DIR__.'/../extension.neon',
    ];
    RuleTestCase::$rule = RuleTestCase::resolveRule(StaticTestClosureRule::class);
});

test('static closures are reported', function (): void {
    $this->analyse([
        __DIR__.'/data/static-test-closure.php',
    ], [
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            7,
        ],
        [
            'Test closure passed to test() must not be static. Remove the `static` keyword.',
            11,
        ],
        [
            'Test closure passed to describe() must not be static. Remove the `static` keyword.',
            15,
        ],
        [
            'Test closure passed to beforeEach() must not be static. Remove the `static` keyword.',
            21,
        ],
        [
            'Test closure passed to afterEach() must not be static. Remove the `static` keyword.',
            24,
        ],
        [
            'Test closure passed to beforeAll() must not be static. Remove the `static` keyword.',
            27,
        ],
        [
            'Test closure passed to afterAll() must not be static. Remove the `static` keyword.',
            30,
        ],
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            33,
        ],
    ]);
});

test('static closures are reported across every pest function', function (): void {
    $this->analyse([
        __DIR__.'/data/static-test-closure-exhaustive.php',
    ], [
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            5,
        ],
        [
            'Test closure passed to test() must not be static. Remove the `static` keyword.',
            9,
        ],
        [
            'Test closure passed to describe() must not be static. Remove the `static` keyword.',
            13,
        ],
        [
            'Test closure passed to beforeEach() must not be static. Remove the `static` keyword.',
            17,
        ],
        [
            'Test closure passed to afterEach() must not be static. Remove the `static` keyword.',
            19,
        ],
        [
            'Test closure passed to beforeAll() must not be static. Remove the `static` keyword.',
            21,
        ],
        [
            'Test closure passed to afterAll() must not be static. Remove the `static` keyword.',
            23,
        ],
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            25,
        ],
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            27,
        ],
        [
            'Test closure passed to it() must not be static. Remove the `static` keyword.',
            29,
        ],
    ]);
});

test('only closures passed to Pest functions are reported', function (): void {
    $this->analyse([
        __DIR__.'/data/static-test-closure-function-resolution.php',
    ], [
        [
            'Test closure passed to test() must not be static. Remove the `static` keyword.',
            8,
        ],
        [
            'Test closure passed to test() must not be static. Remove the `static` keyword.',
            18,
        ],
    ]);
});
