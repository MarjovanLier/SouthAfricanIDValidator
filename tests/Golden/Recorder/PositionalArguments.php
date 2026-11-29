<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use ReflectionException;
use ReflectionFunctionAbstract;
use ReflectionParameter;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;

/**
 * Puts the arguments of a call in parameter order, so a golden file holds the same list however a test named them.
 *
 * @psalm-immutable
 */
final readonly class PositionalArguments
{
    /**
     * Gives the arguments by position: named arguments move to their parameter's place, and each skipped
     * optional parameter gets its default value.
     *
     * @param array<array-key, mixed> $arguments
     *
     * @return list<mixed>
     *
     * @throws ReflectionException
     *
     * @psalm-pure
     */
    public static function order(ReflectionFunctionAbstract $function, array $arguments): array
    {
        $passed = array_filter(
            $function->getParameters(),
            static fn(ReflectionParameter $parameter): bool => (
                array_key_exists($parameter->getPosition(), $arguments)
                || array_key_exists($parameter->getName(), $arguments)
                || $parameter->isDefaultValueAvailable()
            ),
        );

        return array_values(array_map(
            /**
             * @throws ReflectionException
             */
            static fn(ReflectionParameter $parameter): mixed => self::value($parameter, $arguments),
            $passed,
        ));
    }

    /**
     * Gives the value a parameter receives: its positional argument, its named argument, or its default.
     *
     * @param array<array-key, mixed> $arguments
     *
     * @throws ReflectionException
     *
     * @psalm-pure
     */
    private static function value(ReflectionParameter $parameter, array $arguments): mixed
    {
        $position = $parameter->getPosition();
        if (array_key_exists($position, $arguments)) {
            return $arguments[$position];
        }

        $name = $parameter->getName();
        if (array_key_exists($name, $arguments)) {
            return $arguments[$name];
        }

        return $parameter->getDefaultValue();
    }
}
