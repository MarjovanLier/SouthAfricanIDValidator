<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionClass;
use ReflectionException;
use ReflectionParameter;
use stdClass;

use function array_map;
use function class_exists;
use function str_starts_with;

/**
 * Builds the object that an {"object": class, "properties": {...}} value describes.
 */
final readonly class GoldenObject
{
    /**
     * The namespace of the library classes that a golden file may name.
     */
    private const string LIBRARY_NAMESPACE = 'MarjovanLier\\SouthAfricanIDValidator\\';

    /**
     * Builds the object. A library class gets each constructor argument from the property of the same name,
     * so a derived property is computed again.
     *
     * @param array<array-key, mixed> $value
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function decode(array $value): object
    {
        $class = GoldenType::text(GoldenType::field($value, 'object'));
        $properties = array_map(GoldenValue::decode(...), GoldenType::record(GoldenType::field($value, 'properties')));

        if ($class === stdClass::class) {
            return (object) $properties;
        }

        Assert::assertTrue(
            str_starts_with($class, self::LIBRARY_NAMESPACE) && class_exists($class),
            "{$class} must be a library class",
        );

        $reflectionClass = new ReflectionClass($class);
        $constructor = $reflectionClass->getConstructor();
        Assert::assertNotNull($constructor, "{$class} needs a constructor to be rebuilt");

        $arguments = array_map(
            static fn(ReflectionParameter $reflectionParameter): mixed => (
                $properties[$reflectionParameter->getName()] ?? null
            ),
            $constructor->getParameters(),
        );

        return $reflectionClass->newInstance(...$arguments);
    }
}
