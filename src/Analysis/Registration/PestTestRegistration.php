<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

final readonly class PestTestRegistration
{
    private function __construct(
        public string $filePath,
        public ?string $name,
        public int $line,
        public PestTestRegistrationCertainty $certainty,
    ) {}

    public static function known(string $filePath, string $name, int $line): self
    {
        return new self($filePath, $name, $line, PestTestRegistrationCertainty::Known);
    }

    public static function unknown(string $filePath, int $line): self
    {
        return new self($filePath, null, $line, PestTestRegistrationCertainty::Unknown);
    }
}
