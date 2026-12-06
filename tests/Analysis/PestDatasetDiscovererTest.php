<?php

declare(strict_types=1);

use Pest\PHPStan\Analysis\Registration\PestDatasetDefinition;
use Pest\PHPStan\Analysis\Registration\PestDatasetDiscoverer;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use Pest\Repositories\DatasetsRepository;
use Pest\Support\DatasetInfo;

test('matches Pest runtime scope resolution for root and nested datasets', function (): void {
    $testDirectory = dirname(__DIR__, 2).'/tests/Fixtures/DatasetResolution/Positive';
    $testFile = $testDirectory.'/Feature/Nested/ResolvedFixture.php';
    $discoverer = new PestDatasetDiscoverer(new PestFileDiscoverer([$testDirectory], '', [$testDirectory]));
    $result = $discoverer->discover($testFile);
    $scopes = array_map(static fn (PestDatasetDefinition $definition): string => $definition->scope, $result->definitions);
    sort($scopes);
    $runtimeScopes = [];

    foreach ($result->definitions as $definition) {
        if (basename($definition->filePath) === 'Pest.php') {
            continue;
        }

        require_once $definition->filePath;

        $runtimeScopes[] = DatasetInfo::scope($definition->filePath);
        $resolved = DatasetsRepository::resolve([$definition->name], $testFile);

        expect($resolved)->not->toBeNull();
    }

    sort($runtimeScopes);

    expect($result->complete)->toBeTrue()
        ->and($scopes)->toBe([
            $testDirectory,
            $testDirectory,
            $testDirectory.'/Feature',
            $testDirectory.'/Feature',
        ])
        ->and($runtimeScopes)->toBe([
            $testDirectory,
            $testDirectory.'/Feature',
            $testDirectory.'/Feature',
        ]);
});

test('scopes cached dataset source results to the applicable test directory', function (): void {
    $sourceFile = dirname(__DIR__, 2).'/tests/Fixtures/DatasetResolution/Positive/Pest.php';
    $testDirectory = dirname($sourceFile);
    $discoverer = new PestDatasetDiscoverer(new PestFileDiscoverer([], '', []));
    $discoverSource = new ReflectionMethod(PestDatasetDiscoverer::class, 'discoverSource');

    /** @var array{definitions: list<PestDatasetDefinition>, complete: bool} $rootDiscovery */
    $rootDiscovery = $discoverSource->invoke($discoverer, $sourceFile, $testDirectory);

    /** @var array{definitions: list<PestDatasetDefinition>, complete: bool} $nestedDiscovery */
    $nestedDiscovery = $discoverSource->invoke($discoverer, $sourceFile, $testDirectory.'/Nested');

    expect($rootDiscovery['definitions'][0]->scope)->toBe($testDirectory)
        ->and($nestedDiscovery['definitions'][0]->scope)->toBe($sourceFile);
});

test('does not discover datasets from first-class callable references', function (): void {
    $testDirectory = dirname(__DIR__, 2).'/tests/Fixtures/DatasetResolution/CallableReferences';
    $testFile = $testDirectory.'/TestFixture.php';
    $discoverer = new PestDatasetDiscoverer(new PestFileDiscoverer([$testDirectory], '', [$testDirectory]));
    $result = $discoverer->discover($testFile);

    expect($result->complete)->toBeFalse()
        ->and(array_map(static fn (PestDatasetDefinition $definition): string => $definition->name, $result->definitions))->toBe(['known']);
});
