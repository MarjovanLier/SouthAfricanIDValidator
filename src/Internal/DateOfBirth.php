<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Internal;

use MarjovanLier\StringManipulation\StringManipulation;

use function ctype_digit;

/**
 * Validates the YYMMDD date of birth in a South African ID number.
 *
 * Not for direct use: use SouthAfricanIDValidator.
 */
final readonly class DateOfBirth
{
    /**
     * The centuries a two-digit year can belong to.
     *
     * The 13-digit ID system was introduced in 1980 and included people born in the 1800s.
     */
    private const array CENTURIES = ['18', '19', '20'];

    /**
     * Checks whether a YYMMDD string is a calendar date in at least one possible century.
     *
     * @param string $date The date part of the ID, in YYMMDD format.
     *
     * @return bool True if the date is valid in the 1800s, 1900s or 2000s, false otherwise.
     */
    public static function isValid(string $date): bool
    {
        // The date parser throws on a NUL byte. The length needs no check: a date that the parser can format
        // back to the same eight characters has exactly six digits after the century.
        if (!ctype_digit($date)) {
            return false;
        }

        foreach (self::CENTURIES as $century) {
            $isValidDate = StringManipulation::isValidDate($century . $date, format: 'Ymd');

            if ($isValidDate) {
                return true;
            }
        }

        return false;
    }
}
