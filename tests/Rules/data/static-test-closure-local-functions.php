<?php

declare(strict_types=1);

namespace StaticClosureFixture\Shadowed;

use Closure;

function test(string $description, Closure $closure): void {}
