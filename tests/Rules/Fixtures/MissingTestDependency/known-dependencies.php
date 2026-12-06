<?php

declare(strict_types=1);

test('creates invoice', function (): void {});
test('sends receipt')->depends('creates invoice');
test('runs an it test')->depends('it sends receipt');
it('sends receipt', function (): void {});

describe('billing', function (): void {
    test('stores receipt', function (): void {});
    test('sends receipt')->depends('stores receipt');
    test('missing nested target')->depends('creates invoice');
});

test('Creates ASCII account', function (): void {});
test('requires exact ASCII case')->depends('creates ASCII account');
test('Ä creates account', function (): void {});
test('requires exact Unicode case')->depends('ä creates account');
