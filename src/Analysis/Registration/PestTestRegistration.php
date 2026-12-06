<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestTestRegistration
{
    /**
     * @param  list<PestDatasetReference>  $datasetReferences
     * @param  list<PestTestDependencyReference>  $dependencyReferences
     */
    private function __construct(
        public string $filePath,
        public ?string $name,
        public int $line,
        public PestTestRegistrationCertainty $certainty,
        public array $datasetReferences,
        public array $dependencyReferences,
        public bool $hasDatasetProvider,
    ) {}

    /**
     * @param  list<PestDatasetReference>  $datasetReferences
     * @param  list<PestTestDependencyReference>  $dependencyReferences
     */
    public static function known(
        string $filePath,
        string $name,
        int $line,
        array $datasetReferences = [],
        array $dependencyReferences = [],
        bool $hasDatasetProvider = false,
    ): self {
        return new self($filePath, $name, $line, PestTestRegistrationCertainty::Known, $datasetReferences, $dependencyReferences, $hasDatasetProvider);
    }

    public static function unknown(string $filePath, int $line): self
    {
        return new self($filePath, null, $line, PestTestRegistrationCertainty::Unknown, [], [], false);
    }
}
