<?php

declare(strict_types=1);

test('known test', function (): void {});

if (getenv('REGISTRATION_MODEL_CONDITION')) {
    test('conditional test', function (): void {});
}

test('dynamic '.$name, function (): void {});
