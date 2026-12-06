<?php

declare(strict_types=1);

use Pest\PHPStan\Rules\MissingTestDependencyRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    RuleTestCase::$additionalConfigFiles = [__DIR__.'/../extension.neon'];
    RuleTestCase::$rule = RuleTestCase::resolveRule(MissingTestDependencyRule::class);
});

test('reports dependencies outside the test name and describe scope', function (): void {
    $this->analyse([
        __DIR__.'/Fixtures/MissingTestDependency/known-dependencies.php',
    ], [
        [
            'A test named [`billing` → creates invoice] does not exist.',
            13,
        ],
        [
            'A test named [creates ASCII account] does not exist.',
            17,
        ],
        [
            'A test named [ä creates account] does not exist.',
            19,
        ],
    ]);
});

test('does not report missing dependencies when registrations use dataset providers', function (): void {
    $this->analyse([
        __DIR__.'/Fixtures/MissingTestDependency/dataset-providers.php',
    ], []);
});

test('does not report missing dependencies when registration is incomplete', function (): void {
    $this->analyse([
        __DIR__.'/Fixtures/MissingTestDependency/incomplete-registration.php',
    ], []);
});
