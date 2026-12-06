<?php

declare(strict_types=1);

$values = [1, 2];

test('consumer')->depends('missing target')->with($values);
test('inline provider')->with([[1, 2]]);
test('closure provider')->with(static function (): Generator {
    yield [1];
});
