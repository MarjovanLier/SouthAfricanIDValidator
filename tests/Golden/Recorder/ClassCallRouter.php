<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeVisitorAbstract;

use function str_starts_with;

/**
 * Routes each static call and each `new` of a library class in a test through GoldenRecorder.
 *
 * The helpers are public static: Rector makes a private static method that an instance method calls
 * non-static, and Phan then asks for a private method that does not use $this to be static.
 */
final class ClassCallRouter extends NodeVisitorAbstract
{
    /**
     * The namespace of the library; its Tests namespace is not part of the library.
     */
    private const string LIBRARY = 'MarjovanLier\\SouthAfricanIDValidator\\';

    /**
     * Replaces a static call or `new` after its arguments have been routed.
     */
    #[Override]
    public function leaveNode(Node $node): ?Node
    {
        if ($node instanceof StaticCall) {
            return self::staticCall($node);
        }

        if ($node instanceof New_) {
            return self::construction($node);
        }

        return null;
    }

    /**
     * Routes a static call to a library class.
     */
    public static function staticCall(StaticCall $node): ?StaticCall
    {
        $class = $node->class;
        $name = $node->name;
        if (!$class instanceof Name || !$name instanceof Identifier || !self::isLibrary($class)) {
            return null;
        }

        $className = RecorderCall::text($class->toString());
        $method = RecorderCall::text($name->toString());
        $isCallable = $node->isFirstClassCallable();
        if ($isCallable) {
            return RecorderCall::call('callable', [$className, $method]);
        }

        return RecorderCall::call('callStatic', [$className, $method, RecorderCall::arguments($node->args)]);
    }

    /**
     * Routes `new` of a library class as a call to its constructor.
     */
    public static function construction(New_ $node): ?StaticCall
    {
        $class = $node->class;
        if (!$class instanceof Name || !self::isLibrary($class)) {
            return null;
        }

        return RecorderCall::call('callStatic', [
            RecorderCall::text($class->toString()),
            RecorderCall::text('__construct'),
            RecorderCall::arguments($node->args),
        ]);
    }

    /**
     * Checks whether a name is a library class, not a test class or self, static or parent.
     *
     * @mutation-free
     */
    public static function isLibrary(Name $name): bool
    {
        $class = $name->toString();

        return (
            !$name->isSpecialClassName()
            && str_starts_with($class, self::LIBRARY)
            && !str_starts_with($class, self::LIBRARY . 'Tests\\')
        );
    }
}
