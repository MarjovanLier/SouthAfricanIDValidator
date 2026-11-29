<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Contract;

use ArrayAccess;

/**
 * The result of validating a South African ID number, readable as an object or as an array.
 *
 * @api
 *
 * @extends ArrayAccess<string, bool|array{year: string, month: string, day: string}|string|null>
 */
interface ValidationResultInterface extends ArrayAccess
{
    /**
     * Returns the result as an associative array (legacy format).
     *
     * @return array<string, bool|array<string, string>|string|null>
     *
     * @psalm-capabilities read-props
     */
    public function toArray(): array;

    /**
     * Checks if the result represents a valid South African citizen.
     *
     * @psalm-capabilities read-props
     */
    public function isSouthAfricanCitizen(): bool;

    /**
     * Checks if the result represents a valid male.
     *
     * @psalm-capabilities read-props
     */
    public function isMale(): bool;

    /**
     * Checks if the result represents a valid female.
     *
     * @psalm-capabilities read-props
     */
    public function isFemale(): bool;
}
