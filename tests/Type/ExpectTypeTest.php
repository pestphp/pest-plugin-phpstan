<?php

declare(strict_types=1);

use Tests\TestCase;

test('expect function types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/expect-function.php');
});

test('test closure types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-closures.php');
});

test('bare test() call types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-function.php');
});

test('with closure types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-with-closures.php');
});

test('expectation method types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/expectation-methods.php');
});

test('test call method types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-call-methods.php');
});

test('pest function types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/pest-functions.php');

    if (function_exists('fixture')) {
        yield from TestCase::gatherAssertTypes(__DIR__.'/data/pest-functions-fixture.php');
    }
});

test('arch expectation types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/arch-expectations.php');
});

test('higher order expectation types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/higher-order-expectations.php');
});

test('hook property types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-hook-properties.php');
});

test('test call chain method types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-call-chain-methods.php');
});

test('exhaustive expect value types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/expect-values-exhaustive.php');
});

test('exhaustive expectation matcher types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/expectation-matchers-exhaustive.php');
});

test('exhaustive higher order expectation types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/higher-order-exhaustive.php');
});

test('never receiver is not an expectation', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/never-receiver.php');
});

test('exhaustive test call types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-call-exhaustive.php');
});

test('exhaustive hook property types', function (string $assertType, string $file, mixed ...$args): void {
    $this->assertFileAsserts($assertType, $file, ...$args);
})->with(function (): Iterator {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/test-hook-properties-exhaustive.php');
});

test('it infers strict membership in positive literal lists', function (string $file, mixed ...$args): void {
    $this->assertFileAsserts($file, ...$args);
})->with(function (): iterable {
    yield from TestCase::gatherAssertTypes(__DIR__.'/data/expectation-membership.php');
});
