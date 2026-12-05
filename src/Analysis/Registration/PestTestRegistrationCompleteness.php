<?php

declare(strict_types=1);

namespace Pest\PHPStan\Analysis\Registration;

enum PestTestRegistrationCompleteness
{
    case Complete;

    case Incomplete;
}
