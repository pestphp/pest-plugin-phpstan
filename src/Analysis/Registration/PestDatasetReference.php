<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestDatasetReference
{
    public function __construct(
        public string $name,
        public int $line,
    ) {}
}
