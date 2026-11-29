<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionException;

use function array_is_list;
use function array_key_first;
use function array_keys;
use function array_map;
use function array_reduce;
use function hex2bin;
use function implode;
use function is_array;

/**
 * Turns a golden file value back into its PHP value. GoldenEncoder describes the form.
 */
final readonly class GoldenValue
{
    /**
     * Gives the PHP value of a golden file value.
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function decode(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::decode(...), $value);
        }

        $tag = array_key_first($value);
        if ($tag === 'bytes') {
            return self::bytes($value);
        }

        if ($tag === 'map') {
            return self::map($value);
        }

        return self::decodeObject($value);
    }

    /**
     * Gives the enum case or object that a golden file value describes.
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function decodeObject(mixed $value): object
    {
        $record = GoldenType::record($value);
        $tag = array_key_first($record);
        if ($tag === 'enum') {
            return GoldenEnum::decode($record);
        }

        if ($tag === 'object') {
            return GoldenObject::decode($record);
        }

        Assert::fail('Unknown golden value with the keys ' . implode(', ', array_keys($record)));
    }

    /**
     * Gives the raw string of a {"bytes": "<hex>"} value.
     *
     * @param array<array-key, mixed> $value
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function bytes(array $value): string
    {
        $bytes = hex2bin(GoldenType::text(GoldenType::field($value, 'bytes')));
        Assert::assertIsString($bytes);

        return $bytes;
    }

    /**
     * Gives the array of a {"map": [{"key": key, "value": value}, ...]} value.
     *
     * @param array<array-key, mixed> $value
     *
     * @return array<array-key, mixed>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    private static function map(array $value): array
    {
        $entries = array_map(self::entry(...), GoldenType::items(GoldenType::field($value, 'map')));

        return array_reduce($entries, self::union(...), []);
    }

    /**
     * Adds one map entry to the map built so far. The + operator keeps int keys, where array_merge() would
     * number them again.
     *
     * @param array<array-key, mixed>           $map
     * @param non-empty-array<array-key, mixed> $entry
     *
     * @return non-empty-array<array-key, mixed>
     *
     * @psalm-pure
     */
    private static function union(array $map, array $entry): array
    {
        return $map + $entry;
    }

    /**
     * Gives one {"key": key, "value": value} entry of a map as a one-item array.
     *
     * @return non-empty-array<array-key, mixed>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    private static function entry(mixed $entry): array
    {
        $record = GoldenType::record($entry);

        return [
            GoldenType::key(GoldenType::field($record, 'key')) => self::decode(GoldenType::field($record, 'value')),
        ];
    }
}
