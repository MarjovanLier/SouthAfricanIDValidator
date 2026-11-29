<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Contract;

/**
 * A citizenship status as encoded in a South African ID number.
 *
 * @api
 */
interface CitizenshipInterface
{
    /**
     * The status name: 'south_african_citizen', 'permanent_resident' or 'refugee'.
     */
    public string $value { get; }
}
