<?php

declare(strict_types=1);

use Pest\PHPStan\Rules\DuplicateDatasetDefinitionRule;
use Tests\RuleTestCase;

beforeAll(function (): void {
    RuleTestCase::$additionalConfigFiles = [
        __DIR__.'/../extension.neon',
        __DIR__.'/duplicate-dataset.neon',
    ];
    RuleTestCase::$rule = RuleTestCase::resolveRule(DuplicateDatasetDefinitionRule::class);
});

test('reports repeated dataset declarations in one scope', function (): void {
    $this->analyse([
        dirname(__DIR__, 2).'/phpstan-fixtures/DuplicateDatasetDefinition/SameScope/Datasets.php',
    ], [
        [
            'Dataset [pest_phpstan_duplicate_dataset] is declared more than once in this scope.',
            6,
        ],
    ]);
});

test('allows the same dataset name in different scopes', function (): void {
    $this->analyse([
        dirname(__DIR__, 2).'/phpstan-fixtures/DuplicateDatasetDefinition/DifferentScopes/Feature/Datasets.php',
    ], []);
});

test('does not treat an imported dataset lookalike as a Pest declaration', function (): void {
    $this->analyse([
        dirname(__DIR__, 2).'/phpstan-fixtures/DuplicateDatasetDefinition/ImportedFunction/Datasets.php',
    ], []);
});

test('does not treat a local dataset function as a Pest declaration', function (): void {
    $this->analyse([
        dirname(__DIR__, 2).'/phpstan-fixtures/DuplicateDatasetDefinition/LocalFunction/Datasets.php',
    ], []);
});
