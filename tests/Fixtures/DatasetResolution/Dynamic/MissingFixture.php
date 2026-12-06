<?php

declare(strict_types=1);

test('does not assume dynamic dataset sources are complete', function (string $value): void {
    expect($value)->toBeString();
})->with('pest_phpstan_dataset_absent');
