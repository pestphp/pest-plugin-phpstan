<?php

declare(strict_types=1);

namespace StaticClosureFixture\Shadowed {
    test('local function', static function (): void {});
    namespace\test('explicitly local function', static function (): void {});
    \test('explicit Pest function', static function (): void {});
}

namespace StaticClosureFixture\Imported {
    use function StaticClosureFixture\Shadowed\test;

    test('imported function', static function (): void {});
}

namespace StaticClosureFixture\Fallback {
    test('global fallback', static function (): void {});
    test('non-static Pest closure', function (): void {});
}
