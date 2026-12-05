<?php

declare(strict_types=1);

expect('hello')->not()->toBeInt();
expect('hello')->not->toBeInt();
expect('hello')->not()->toBeString();
expect('hello')->not->toBeString();
expect('hello')->not()->toBeInt()->toBeString();
expect('hello')->not->toBeInt()->toBeString();

expect('hello')->toBeInt();
expect('hello')->toBeString();
