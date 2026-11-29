<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Internal;

use function gettype;
use function is_scalar;

/**
 * Describes an arbitrary value for an exception message.
 *
 * Not for direct use: use SouthAfricanIDValidator.
 *
 * @psalm-pure
 */
final readonly class ValueDescriber
{
    /**
     * Returns a scalar as a string and any other value as its type name.
     *
     * @param mixed $value The value to describe.
     *
     * @psalm-pure
     */
    public static function describe(mixed $value): string
    {
        if (is_scalar($value)) {
            return (string) $value;
        }

        return gettype($value);
    }
}
