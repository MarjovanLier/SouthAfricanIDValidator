<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use BackedEnum;

use function array_is_list;
use function array_keys;
use function array_map;
use function array_values;
use function bin2hex;
use function get_object_vars;
use function is_array;
use function is_object;
use function is_string;
use function mb_check_encoding;

/**
 * Gives a PHP value in its golden file form.
 *
 * JSON scalars and lists stand for themselves. Every other value is a JSON object with one tag:
 * {"bytes": "<hex>"} for a string that is not valid UTF-8, {"map": [{"key": key, "value": value}, ...]} for
 * an array that is not a list (keys as PHP stores them, so an all-digit key is an int), {"enum": class,
 * "case": name, "value": backing value} for an enum case, and {"object": class, "properties": {...}} for an
 * object.
 */
final readonly class GoldenEncoder
{
    /**
     * Gives a value in its golden file form.
     */
    public static function encode(mixed $value): mixed
    {
        if (is_string($value)) {
            if (mb_check_encoding($value, encoding: 'UTF-8')) {
                return $value;
            }

            return ['bytes' => bin2hex($value)];
        }

        if (is_array($value)) {
            return self::encodeArray($value);
        }

        if ($value instanceof BackedEnum) {
            return ['enum' => $value::class, 'case' => $value->name, 'value' => $value->value];
        }

        if (is_object($value)) {
            return ['object' => $value::class, 'properties' => array_map(self::encode(...), get_object_vars($value))];
        }

        return $value;
    }

    /**
     * Gives an array in its golden file form.
     *
     * @param array<array-key, mixed> $array
     *
     * @return array<array-key, mixed>
     */
    private static function encodeArray(array $array): array
    {
        if (array_is_list($array)) {
            return array_map(self::encode(...), $array);
        }

        return ['map' => array_map(self::entry(...), array_keys($array), array_values($array))];
    }

    /**
     * Gives one key and value of an array that is not a list, in golden file form.
     *
     * @return array{key: int|string, value: mixed}
     */
    private static function entry(int|string $key, mixed $value): array
    {
        return ['key' => $key, 'value' => self::encode($value)];
    }
}
