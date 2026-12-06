<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestTestRegistrationDiscoveryResult
{
    /**
     * @param  list<PestTestRegistration>  $registrations
     */
    public function __construct(
        public array $registrations,
        public PestTestRegistrationCompleteness $completeness,
    ) {}
}
