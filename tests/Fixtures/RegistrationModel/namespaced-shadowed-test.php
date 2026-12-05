<?php

declare(strict_types=1);

namespace Fixture;

function test(string $description): void {}

test('shadowed description');
test('shadowed description');

\test('global description');
\test('global description');
