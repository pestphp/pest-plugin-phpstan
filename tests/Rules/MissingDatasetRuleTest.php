<?php

declare(strict_types=1);

use Pest\PHPStan\Rules\MissingDatasetRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    RuleTestCase::$additionalConfigFiles = [
        __DIR__.'/../extension.neon',
        __DIR__.'/dataset-resolution.neon',
    ];
    RuleTestCase::$rule = RuleTestCase::resolveRule(MissingDatasetRule::class);
});

test('reports a missing named dataset', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/Missing/MissingFixture.php',
    ], [
        [
            'A dataset named [pest_phpstan_dataset_missing] does not exist.',
            7,
        ],
    ]);
});

test('reports missing datasets inherited from hooks and describe scopes', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/Missing/InheritedMissingFixture.php',
    ], [
        [
            'A dataset named [pest_phpstan_dataset_missing_hook] does not exist.',
            5,
        ],
        [
            'A dataset named [pest_phpstan_dataset_missing_describe] does not exist.',
            11,
        ],
    ]);
});

test('resolves datasets from the root and the closest scoped directory', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/Positive/Feature/Nested/ResolvedFixture.php',
    ], []);
});

test('does not resolve a dataset declared outside the test scope', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/ScopedOut/Unit/OutOfScopeFixture.php',
    ], [
        [
            'A dataset named [pest_phpstan_dataset_feature_only] does not exist.',
            7,
        ],
    ]);
});

test('matches Pest dataset scope prefix resolution', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/ScopedOut/FeatureOther/PrefixFixture.php',
    ], []);
});

test('does not report missing names when a dataset source is conditional', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/Dynamic/MissingFixture.php',
    ], []);
});

test('does not report missing names when a dataset source contains a callable reference', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/CallableReferences/MissingFixture.php',
    ], []);
});

test('does not report missing names when test registration is conditional', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/IncompleteRegistration/ConditionalFixture.php',
    ], []);
});

test('does not treat a nested Pest config as a dataset source', function (): void {
    $this->analyse([
        __DIR__.'/../Fixtures/DatasetResolution/NestedConfig/Feature/NestedConfigFixture.php',
    ], [
        [
            'A dataset named [pest_phpstan_nested_config_dataset] does not exist.',
            7,
        ],
    ]);
});
