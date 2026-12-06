<?php

declare(strict_types=1);

describe('outer', function (): void {
    it('duplicated', function (): void {});

    it('duplicated', function (): void {});

    it('collides', function (): void {});

    test('it collides', function (): void {});

    describe('inner', function (): void {
        test('nested duplicate', function (): void {});

        test('nested duplicate', function (): void {});
    });
});

describe('other outer', function (): void {
    it('duplicated', function (): void {});
});

$describe = describe(...);
$test = test(...);
