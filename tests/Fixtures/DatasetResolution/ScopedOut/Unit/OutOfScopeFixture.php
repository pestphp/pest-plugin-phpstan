<?php

declare(strict_types=1);

test('uses a dataset outside its scope', function (string $value): void {
    expect($value)->toBeString();
})->with('pest_phpstan_dataset_feature_only');
