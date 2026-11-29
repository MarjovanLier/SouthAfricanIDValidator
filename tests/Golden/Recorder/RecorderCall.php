<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;

use function array_map;

/**
 * Builds the syntax nodes of a call to GoldenRecorder.
 */
final readonly class RecorderCall
{
    /**
     * Gives the node for GoldenRecorder::$method(...$arguments).
     *
     * @param list<Expr> $arguments
     */
    public static function call(string $method, array $arguments): StaticCall
    {
        return new StaticCall(
            new FullyQualified(GoldenRecorder::class),
            $method,
            array_map(static fn(Expr $argument): Arg => new Arg($argument), $arguments),
        );
    }

    /**
     * Gives the arguments of a call as one array literal, keeping each name as a key and each spread.
     *
     * @param array<Node> $arguments
     */
    public static function arguments(array $arguments): Array_
    {
        $items = [];
        foreach ($arguments as $argument) {
            // Only a placeholder, as in foo(...), is not an Arg; the routers handle a first-class callable apart.
            if (!$argument instanceof Arg) {
                continue;
            }

            $key = $argument->name === null ? null : new String_($argument->name->toString());
            $items[] = new ArrayItem($argument->value, $key, unpack: $argument->unpack);
        }

        return new Array_($items, ['kind' => Array_::KIND_SHORT]);
    }

    /**
     * Gives the node for a string literal.
     */
    public static function text(string $value): String_
    {
        return new String_($value);
    }
}
