<?php

declare(strict_types=1);

beforeEach()->with('pest_phpstan_dataset_base');

test('uses root Pest config dataset', function (string $value): void {
    expect($value)->toBe('root');
})->with('pest_phpstan_dataset_root');

describe('scoped tests', function (): void {
    test('uses feature dataset', function (string $value): void {
        expect($value)->toBeIn(['base', 'scoped']);
    });
})->with('pest_phpstan_dataset_scoped');

test('uses nested dataset file', function (string $value): void {
    expect($value)->toBeIn(['base', 'nested']);
})->with('pest_phpstan_dataset_nested');
