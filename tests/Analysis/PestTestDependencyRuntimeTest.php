<?php

declare(strict_types=1);

use Pest\Factories\TestCaseMethodFactory;
use Pest\PHPStan\Analysis\Registration\PestTestRegistration;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCertainty;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationDiscoverer;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use Pest\Support\Description;
use Pest\Support\Str;
use PHPUnit\Framework\Attributes\Depends;

it('matches dependency method names produced by Pest runtime evaluation', function (): void {
    $filePath = __DIR__.'/../Rules/Fixtures/MissingTestDependency/known-dependencies.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $registrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );
    $registration = array_values(array_filter(
        $registrations,
        static fn (PestTestRegistration $registration): bool => $registration->name === '`billing` → sends receipt',
    ))[0];
    $reference = $registration->dependencyReferences[0];
    $factory = new TestCaseMethodFactory('tests/Fixtures/MissingTestDependency/known-dependencies.php', static fn (): null => null);
    $factory->description = Str::describe([new Description('billing')], 'sends receipt');
    $factory->describing = [new Description('billing')];
    $factory->depends = ['stores receipt'];

    $expectedMethodName = Str::evaluable($reference->name);
    $runtimeAttribute = sprintf('#[\\%s(%s)]', Depends::class, var_export($expectedMethodName, true));

    expect($reference->name)->toBe('`billing` → stores receipt')
        ->and($factory->buildForEvaluation())->toContain($runtimeAttribute);
});

it('does not interpret callable references as dataset or dependency arguments', function (): void {
    $filePath = __DIR__.'/../Fixtures/DatasetResolution/CallableReferences/TestFixture.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);

    expect($result->registrations)->toHaveCount(5)
        ->and($result->registrations[1]->datasetReferences)->toBeEmpty()
        ->and($result->registrations[1]->hasDatasetProvider)->toBeFalse()
        ->and($result->registrations[2]->dependencyReferences)->toBeEmpty()
        ->and($result->registrations[3]->datasetReferences)->toBeEmpty()
        ->and($result->registrations[4]->dependencyReferences)->toBeEmpty();
});
