<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use BackedEnum;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;

use function array_key_exists;
use function array_keys;
use function is_int;
use function is_string;

/**
 * Reads fields of decoded golden file JSON and narrows them to the types a golden file promises.
 *
 * A field name is a parameter, so a call site never reads a literal key from an unshaped array.
 */
final readonly class GoldenType
{
    /**
     * Gives a field of a JSON object, or null when the field is absent.
     *
     * @param array<array-key, mixed> $record
     *
     * @psalm-pure
     */
    public static function field(array $record, string $name): mixed
    {
        return $record[$name] ?? null;
    }

    /**
     * Tells whether a JSON object has a field.
     *
     * @param array<array-key, mixed> $record
     *
     * @psalm-pure
     */
    public static function has(array $record, string $name): bool
    {
        return array_key_exists($name, $record);
    }

    /**
     * Narrows a value to a string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function text(mixed $value): string
    {
        Assert::assertIsString($value);

        return $value;
    }

    /**
     * Narrows a value to an int or a string, such as an array key or an enum backing value.
     *
     * @throws AssertionFailedError
     */
    public static function key(mixed $value): int|string
    {
        if (is_int($value) || is_string($value)) {
            return $value;
        }

        Assert::fail('A golden key or backing value must be an int or a string.');
    }

    /**
     * Narrows a value to a list.
     *
     * @return list<mixed>
     *
     * @throws ExpectationFailedException
     */
    public static function items(mixed $value): array
    {
        Assert::assertIsList($value);

        return $value;
    }

    /**
     * Narrows a value to an array with string keys, such as one JSON object.
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function record(mixed $value): array
    {
        Assert::assertIsArray($value);
        Assert::assertContainsOnlyString(array_keys($value));

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * Narrows a value to the rows of a data provider.
     *
     * @return iterable<mixed>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function rows(mixed $value): iterable
    {
        Assert::assertIsIterable($value);

        return $value;
    }

    /**
     * Narrows a value to a backed enum case.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function backedEnum(mixed $value): BackedEnum
    {
        Assert::assertInstanceOf(BackedEnum::class, $value);

        return $value;
    }
}
