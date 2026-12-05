<?php

declare(strict_types=1);

use Pest\Exceptions\DatasetAlreadyExists;
use Pest\Repositories\DatasetsRepository;

test('Pest accepts empty datasets and rejects same-scope duplicate definitions', function (): void {
    $emptyDataset = 'pest_phpstan_empty_runtime_'.bin2hex(random_bytes(8));
    $duplicateDataset = 'pest_phpstan_duplicate_runtime_'.bin2hex(random_bytes(8));
    $scope = __DIR__;
    $testFile = __FILE__;

    DatasetsRepository::set($emptyDataset, [], $scope);
    DatasetsRepository::set($duplicateDataset, [['value' => 'first']], $scope);

    expect(DatasetsRepository::resolve([$emptyDataset], $testFile))->toBeEmpty()
        ->and(fn () => DatasetsRepository::set($duplicateDataset, [['value' => 'second']], $scope))
        ->toThrow(DatasetAlreadyExists::class);
});
