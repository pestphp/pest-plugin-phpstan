<?php

declare(strict_types=1);

use Pest\PHPStan\Analysis\Registration\PestTestRegistration;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCertainty;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationCompleteness;
use Pest\PHPStan\Analysis\Registration\PestTestRegistrationDiscoverer;
use Pest\PHPStan\Type\Pest\PestFileDiscoverer;
use Pest\Support\Str;
use Symfony\Component\Process\Process;

it('discovers fully qualified names from literal registrations', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/registered-tests.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $knownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );

    expect($result->completeness)->toBe(PestTestRegistrationCompleteness::Complete)
        ->and(array_map(static fn (PestTestRegistration $registration): ?string => $registration->name, $knownRegistrations))->toBe([
            'root test',
            'planned behavior',
            '`billing` → it charges a card',
            '`billing` → `when declined` → keeps the order',
        ]);
});

it('marks conditional and dynamic registrations incomplete', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/partial-registrations.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $knownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );
    $unknownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Unknown,
    );

    expect($result->completeness)->toBe(PestTestRegistrationCompleteness::Incomplete)
        ->and(array_map(static fn (PestTestRegistration $registration): ?string => $registration->name, $knownRegistrations))->toBe([
            'known test',
        ])
        ->and($unknownRegistrations)->toHaveCount(2);
});

it('keeps known registrations when an unrelated function is imported', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/unrelated-function-import.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $knownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );

    expect(array_map(static fn (PestTestRegistration $registration): ?string => $registration->name, array_values($knownRegistrations)))->toBe([
        'duplicate description',
        'duplicate description',
    ]);
});

it('keeps namespaced global Pest calls known and local calls unknown', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/namespaced-shadowed-test.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $knownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );
    $unknownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Unknown,
    );

    expect($result->completeness)->toBe(PestTestRegistrationCompleteness::Incomplete)
        ->and(array_map(static fn (PestTestRegistration $registration): ?string => $registration->name, array_values($knownRegistrations)))->toBe([
            'global description',
            'global description',
        ])
        ->and($unknownRegistrations)->toHaveCount(3);
});

it('keeps calls unknown when a conditional function can shadow Pest', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/conditional-function-shadow.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);

    expect($result->completeness)->toBe(PestTestRegistrationCompleteness::Incomplete)
        ->and(array_filter(
            $result->registrations,
            static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
        ))->toBeEmpty()
        ->and(array_filter(
            $result->registrations,
            static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Unknown,
        ))->toHaveCount(3);
});

it('matches descriptions produced by Pest runtime registration', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/registered-tests.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);
    $knownRegistrations = array_filter(
        $result->registrations,
        static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
    );
    $relativeFilePath = 'tests/Fixtures/RegistrationModel/registered-tests.php';
    $process = new Process([
        PHP_BINARY,
        dirname(__DIR__, 2).'/vendor/bin/pest',
        $relativeFilePath,
        '--list-tests',
        '--colors=never',
    ], dirname(__DIR__, 2));
    $process->mustRun();

    $runtimeNames = array_values(array_filter(array_map(
        static fn (string $line): string => mb_rtrim(mb_trim(mb_substr($line, (int) mb_strrpos($line, '::') + 2)), '.'),
        array_filter(explode(PHP_EOL, $process->getOutput()), static fn (string $line): bool => str_contains($line, '::')),
    )));
    $staticNames = array_map(static fn (PestTestRegistration $registration): string => Str::evaluable((string) $registration->name), $knownRegistrations);

    expect($runtimeNames)->toBe($staticNames);
});

it('does not treat first-class callable references as registrations', function (): void {
    $filePath = __DIR__.'/../Fixtures/RegistrationModel/callable-references.php';
    $discoverer = new PestTestRegistrationDiscoverer(new PestFileDiscoverer([dirname($filePath)]));
    $result = $discoverer->discover($filePath);

    expect($result->completeness)->toBe(PestTestRegistrationCompleteness::Incomplete)
        ->and(array_values(array_filter(
            $result->registrations,
            static fn (PestTestRegistration $registration): bool => $registration->certainty === PestTestRegistrationCertainty::Known,
        )))->toHaveCount(1);
});
