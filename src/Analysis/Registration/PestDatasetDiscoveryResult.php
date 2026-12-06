<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestDatasetDiscoveryResult
{
    /**
     * @param  list<PestDatasetDefinition>  $definitions
     */
    public function __construct(
        public array $definitions,
        public bool $complete,
    ) {}
}
