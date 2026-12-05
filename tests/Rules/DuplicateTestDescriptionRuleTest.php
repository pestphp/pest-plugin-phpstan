<?php

declare(strict_types=1);

namespace Tests\Rules;

use Pest\PHPStan\Rules\DuplicateTestDescriptionRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    RuleTestCase::$additionalConfigFiles = [
        __DIR__.'/../extension.neon',
    ];
    RuleTestCase::$rule = RuleTestCase::resolveRule(DuplicateTestDescriptionRule::class);
});

test('duplicate descriptions are reported', function (): void {
    $this->analyse([
        __DIR__.'/data/duplicate-test-description.php',
    ], [
        [
            "A test with the description 'it does something' already exists in this file.",
            9,
        ],
        [
            "A test with the description 'another test' already exists in this file.",
            17,
        ],
        [
            "A test with the description 'it matches cross-function' already exists in this file.",
            25,
        ],
    ]);
});

test('duplicate descriptions are reported across chains and it prefixes', function (): void {
    $this->analyse([
        __DIR__.'/data/empty-and-duplicate-exhaustive.php',
    ], [
        [
            "A test with the description 'it duplicated it' already exists in this file.",
            19,
        ],
        [
            "A test with the description 'duplicated test' already exists in this file.",
            27,
        ],
        [
            "A test with the description 'it collides with a test' already exists in this file.",
            35,
        ],
        [
            "A test with the description 'it triplicated' already exists in this file.",
            43,
        ],
        [
            "A test with the description 'it triplicated' already exists in this file.",
            47,
        ],
        [
            "A test with the description 'it duplicated through a chain' already exists in this file.",
            55,
        ],
    ]);
});

test('duplicate descriptions are reported inside nested describe blocks', function (): void {
    $this->analyse([
        __DIR__.'/data/nested-duplicate-test-description.php',
    ], [
        [
            "A test with the description '`outer` → it duplicated' already exists in this file.",
            8,
        ],
        [
            "A test with the description '`outer` → it collides' already exists in this file.",
            12,
        ],
        [
            "A test with the description '`outer` → `inner` → nested duplicate' already exists in this file.",
            17,
        ],
    ]);
});

test('duplicate todo descriptions are reported', function (): void {
    $this->analyse([
        __DIR__.'/data/todo-duplicate-test-description.php',
    ], [
        [
            "A test with the description 'planned behavior' already exists in this file.",
            7,
        ],
    ]);
});

test('namespaced local functions are not treated as Pest registrations', function (): void {
    $this->analyse([
        __DIR__.'/data/namespaced-global-test-description.php',
    ], [
        [
            "A test with the description 'global description' already exists in this file.",
            13,
        ],
    ]);
});

test('conditional local functions do not create Pest duplicate diagnostics', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/RegistrationModel/conditional-function-shadow.php',
    ], []);
});
