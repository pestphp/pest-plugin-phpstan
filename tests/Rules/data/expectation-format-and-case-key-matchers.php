<?php

declare(strict_types=1);

expect(42)->toBeUlid();
expect(42)->toBeIpAddress();
expect(42)->toBeMacAddress();
expect(42)->toBeHostname();
expect(42)->toBeDomain();
expect(42)->toBeBase64();
expect(42)->toBeHexadecimal();
expect(42)->toHaveSnakeCaseKeys();
expect(42)->toHaveKebabCaseKeys();
expect(42)->toHaveCamelCaseKeys();
expect(42)->toHaveStudlyCaseKeys();

expect('text')->toBeUlid();
expect('text')->toBeIpAddress();
expect('text')->toBeMacAddress();
expect('text')->toBeHostname();
expect('text')->toBeDomain();
expect('text')->toBeBase64();
expect('text')->toBeHexadecimal();
expect(['key' => 1])->toHaveSnakeCaseKeys();
expect(['key' => 1])->toHaveKebabCaseKeys();
expect(['key' => 1])->toHaveCamelCaseKeys();
expect(['key' => 1])->toHaveStudlyCaseKeys();

expect(42)->not->toBeEmail();

function checkMixedMatcherSubject(mixed $subject): void
{
    expect($subject)->toBeUlid();
    expect($subject)->toHaveSnakeCaseKeys();
}
