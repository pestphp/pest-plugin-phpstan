<?php

declare(strict_types=1);

use Pest\PendingCalls\TestCall;

test('zero retries')->flaky(0);
it('negative named retries')->flaky(tries: -1);
test('default retries')->flaky();
test('one try')->flaky(1);
test('named retries')->flaky(tries: 3);
test('unpacked retries')->flaky(...[1]);
test('unknown name')->flaky(retryCount: 0);
test('callable reference')->flaky(...);

/** @param int<-10, 0> $tries */
function invalidRetryRange(TestCall $test, int $tries): void
{
    $test->flaky($tries);
}

/** @param -1|3 $tries */
function possiblyValidRetries(TestCall $test, int $tries): void
{
    $test->flaky($tries);
}

final class OtherFlaky
{
    public function flaky(int $tries): void {}
}

(new OtherFlaky)->flaky(0);
