<?php

declare(strict_types=1);

beforeEach()->with('pest_phpstan_dataset_missing_hook');

describe('missing inherited data', function (): void {
    test('uses inherited describe data', function (string $value): void {
        expect($value)->toBeString();
    });
})->with('pest_phpstan_dataset_missing_describe');
