<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Contract;

/**
 * A gender as encoded in a South African ID number.
 *
 * @api
 */
interface GenderInterface
{
    /**
     * The gender name, 'female' or 'male'.
     */
    public string $value { get; }
}
