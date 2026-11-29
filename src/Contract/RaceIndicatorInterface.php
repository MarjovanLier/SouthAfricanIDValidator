<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Contract;

/**
 * A race indicator as encoded in the 12th digit of a South African ID number.
 *
 * @api
 */
interface RaceIndicatorInterface
{
    /**
     * The indicator name, for example 'white' or 'unspecified'.
     */
    public string $value { get; }

    /**
     * Returns a human-readable description of the race indicator.
     *
     * @psalm-capabilities read-props
     */
    public function description(): string;

    /**
     * Checks if this is a legacy (apartheid-era) race indicator (0-7).
     *
     * @mutation-free
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function isLegacy(): bool;
}
