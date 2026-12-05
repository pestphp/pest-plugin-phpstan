<?php

declare(strict_types=1);

expect(new stdClass)->toBeInstanceOf(message: Countable::class, class: stdClass::class);
expect(new stdClass)->toBeInstanceOf(message: stdClass::class, class: Countable::class);
expect(new stdClass)->toBeInstanceOf(stdClass::class, message: 'Custom message');
expect(new stdClass)->toBeInstanceOf(...[stdClass::class]);
expect(42)->toBeInstanceOf(...[stdClass::class]);
