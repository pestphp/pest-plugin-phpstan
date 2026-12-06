<?php

declare(strict_types=1);

test('known dataset', function (int $value): void {})->with('known');
test('dataset callable')->with(...);
test('dependency callable')->depends(...);
test('unpacked dataset')->with(...['not-a-static-reference']);
test('unpacked dependency')->depends(...['not-a-static-reference']);
