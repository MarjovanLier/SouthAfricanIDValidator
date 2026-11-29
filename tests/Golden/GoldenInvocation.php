<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Reads the property, builds the object or calls the method that a golden call names.
 */
final readonly class GoldenInvocation
{
    /**
     * Gives the value of the call. Reflection reaches every method and property that the tests reached.
     *
     * @param class-string         $class
     * @param array<string, mixed> $call
     * @param list<mixed>          $arguments
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function invoke(string $class, array $call, ?object $target, array $arguments): mixed
    {
        $isProperty = GoldenType::has($call, 'property');
        if ($isProperty) {
            return new ReflectionProperty($class, GoldenType::text(GoldenType::field($call, 'property')))->getValue(
                $target,
            );
        }

        $method = GoldenType::text(GoldenType::field($call, 'method'));
        if ($method === '__construct') {
            return new ReflectionClass($class)->newInstance(...$arguments);
        }

        return new ReflectionMethod($class, $method)->invoke($target, ...$arguments);
    }
}
