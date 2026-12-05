<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

enum PestTestRegistrationCertainty
{
    case Known;

    case Unknown;
}
