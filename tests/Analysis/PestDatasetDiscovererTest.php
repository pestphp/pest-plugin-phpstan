<?php

declare(strict_types=1);

use Pest\PHPStan\Analysis\Registration\PestDatasetDefinition;
use Pest\PHPStan\Analysis\Registration\PestDatasetDiscoverer;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use Symfony\Component\Process\Process;

test('matches Pest runtime scope resolution for root and nested datasets', function (): void {
    $testDirectory = dirname(__DIR__, 2).'/tests/Fixtures/DatasetResolution/Positive';
    $testFile = $testDirectory.'/Feature/Nested/ResolvedFixture.php';
    $relativeTestDirectory = 'tests/Fixtures/DatasetResolution/Positive';
    $relativeTestFile = $relativeTestDirectory.'/Feature/Nested/ResolvedFixture.php';
    $discoverer = new PestDatasetDiscoverer(new PestFileDiscoverer([$testDirectory], '', [$testDirectory]));
    $result = $discoverer->discover($testFile);
    $process = new Process([
        PHP_BINARY,
        dirname(__DIR__, 2).'/vendor/bin/pest',
        '--test-directory='.$relativeTestDirectory,
        $relativeTestFile,
    ], dirname(__DIR__, 2));
    $process->mustRun();

    $scopes = array_map(static fn (PestDatasetDefinition $definition): string => $definition->scope, $result->definitions);
    sort($scopes);

    expect($result->complete)->toBeTrue()
        ->and($scopes)->toBe([
            $testDirectory,
            $testDirectory,
            $testDirectory.'/Feature',
            $testDirectory.'/Feature',
        ])
        ->and($process->getOutput())->toContain('"passed":3');
});
