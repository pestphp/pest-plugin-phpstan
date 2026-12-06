<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestDatasetDefinition
{
    public function __construct(
        public string $name,
        public string $scope,
        public string $filePath,
        public int $line,
    ) {}
}
