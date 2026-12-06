<?php

declare(strict_types=1);

test('matches the runtime dataset scope prefix', function (string $value): void {
    expect($value)->toBe('feature');
})->with('pest_phpstan_dataset_sibling_prefix');
