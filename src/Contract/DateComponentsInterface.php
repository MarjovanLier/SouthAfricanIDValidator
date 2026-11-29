<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Contract;

use ArrayAccess;
use BadMethodCallException;
use InvalidArgumentException;
use Override;

/**
 * The two-digit year, month and day of birth from a South African ID number.
 *
 * @api
 *
 * @extends ArrayAccess<string, string>
 */
interface DateComponentsInterface extends ArrayAccess
{
    /**
     * The 2-digit year (00-99).
     */
    public string $year { get; }

    /**
     * The 2-digit month (01-12).
     */
    public string $month { get; }

    /**
     * The 2-digit day (01-31).
     */
    public string $day { get; }

    /**
     * Returns the components as an associative array.
     *
     * @return array{year: string, month: string, day: string}
     *
     * @psalm-capabilities read-props
     */
    public function toArray(): array;

    /**
     * Returns the component at an offset: 'year', 'month' or 'day'.
     *
     * @param mixed $offset The offset to retrieve.
     *
     * @throws InvalidArgumentException If the offset is not a component name.
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function offsetGet(mixed $offset): string;

    /**
     * Always fails, because the components are immutable.
     *
     * @param mixed $offset The offset.
     * @param mixed $value  The value.
     *
     * @return never
     *
     * @throws BadMethodCallException Always.
     *
     * @psalm-pure
     */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void;

    /**
     * Always fails, because the components are immutable.
     *
     * @param mixed $offset The offset.
     *
     * @return never
     *
     * @throws BadMethodCallException Always.
     *
     * @psalm-pure
     */
    #[Override]
    public function offsetUnset(mixed $offset): void;
}
