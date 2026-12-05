<?php

declare(strict_types=1);

namespace Fixture;

if (function_exists('register_local_test')) {
    function test(string $description): void {}
}

test('shadowed description');
test('shadowed description');
