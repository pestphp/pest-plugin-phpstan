<?php

declare(strict_types=1);

test('does not load a nested Pest config dataset', function (string $value): void {
    expect($value)->toBeString();
})->with('pest_phpstan_nested_config_dataset');
