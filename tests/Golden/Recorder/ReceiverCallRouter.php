<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\NodeVisitorAbstract;

/**
 * Routes each method call and property read whose receiver is not $this through GoldenRecorder.
 *
 * The receiver is only known when the test runs, so GoldenRecorder records the calls that reach a library
 * object and runs the others unrecorded. The tests never write a property outside $this, so a routed property
 * read is never the target of an assignment.
 *
 * The helpers are public static: Rector makes a private static method that an instance method calls
 * non-static, and Phan then asks for a private method that does not use $this to be static.
 */
final class ReceiverCallRouter extends NodeVisitorAbstract
{
    /**
     * Replaces a method call or property read after its receiver and arguments have been routed.
     */
    #[Override]
    public function leaveNode(Node $node): ?Node
    {
        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            return self::methodCall($node);
        }

        if ($node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) {
            return self::propertyRead($node);
        }

        return null;
    }

    /**
     * Routes a method call whose receiver is not $this.
     */
    public static function methodCall(MethodCall|NullsafeMethodCall $node): ?StaticCall
    {
        $name = $node->name;
        $isCallable = $node->isFirstClassCallable();
        if (!$name instanceof Identifier || self::isThis($node->var) || $isCallable) {
            return null;
        }

        return RecorderCall::call('callMethod', [
            $node->var,
            RecorderCall::text($name->toString()),
            RecorderCall::arguments($node->args),
        ]);
    }

    /**
     * Routes a property read whose receiver is not $this.
     */
    public static function propertyRead(PropertyFetch|NullsafePropertyFetch $node): ?StaticCall
    {
        $name = $node->name;
        if (!$name instanceof Identifier || self::isThis($node->var)) {
            return null;
        }

        return RecorderCall::call('property', [$node->var, RecorderCall::text($name->toString())]);
    }

    /**
     * Checks whether an expression is the $this variable.
     *
     * @mutation-free
     *
     * @psalm-capabilities read-props
     */
    public static function isThis(Node $node): bool
    {
        if (!$node instanceof Variable) {
            return false;
        }

        return $node->name === 'this';
    }
}
