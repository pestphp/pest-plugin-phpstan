<?php

declare(strict_types=1);

test('valid named exception')->throws(exceptionMessage: stdClass::class, exception: RuntimeException::class);
test('invalid named exception')->throws(exceptionMessage: RuntimeException::class, exception: stdClass::class);
test('mixed argument syntax')->throws(stdClass::class, exceptionMessage: 'message');
test('unpacked exception')->throws(...[RuntimeException::class], exceptionMessage: stdClass::class);
