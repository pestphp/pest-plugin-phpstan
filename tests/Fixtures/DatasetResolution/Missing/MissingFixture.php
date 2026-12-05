<?php

declare(strict_types=1);

test('uses an unregistered dataset', function (string $value): void {
    expect($value)->toBeString();
})->with('pest_phpstan_dataset_missing');
