<?php

declare(strict_types=1);

if (function_exists('pest_phpstan_conditional_test_enabled')) {
    test('may register dynamically', function (string $value): void {
        expect($value)->toBeString();
    })->with('pest_phpstan_dataset_absent');
}
