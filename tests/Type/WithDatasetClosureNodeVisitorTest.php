<?php

declare(strict_types=1);

namespace Tests\Type;

use Pest\PHPStan\Type\Pest\WithDatasetClosureNodeVisitor;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Name\Relative;
use PhpParser\Node\VariadicPlaceholder;

test('dataset closure visitor leaves first class callable references intact', function (): void {
    $placeholder = new VariadicPlaceholder;
    $call = new MethodCall(new FuncCall(new Name('test')), 'with', [$placeholder]);

    new WithDatasetClosureNodeVisitor()->enterNode($call);

    expect($call->getRawArgs())->toBe([$placeholder]);
});

test('dataset closure visitor wraps datasets only for Pest-shaped root calls', function (): void {
    $visitor = new WithDatasetClosureNodeVisitor;

    foreach ([new Name('test'), new FullyQualified('it')] as $name) {
        $argument = new Arg(new Array_([new ArrayItem(new Closure)]));
        $call = new MethodCall(new FuncCall($name), 'with', [$argument]);

        $visitor->enterNode($call);

        expect($argument->value)->toBeInstanceOf(Closure::class);
    }

    foreach ([new Name('Other\\test'), new FullyQualified('Other\\it'), new Relative('test')] as $name) {
        $dataset = new Array_([new ArrayItem(new Closure)]);
        $argument = new Arg($dataset);
        $call = new MethodCall(new FuncCall($name), 'with', [$argument]);

        $visitor->enterNode($call);

        expect($argument->value)->toBe($dataset);
    }
});
