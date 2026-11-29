<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Internal;

use function ctype_digit;
use function strlen;
use function strrev;

/**
 * Applies the Luhn algorithm to digit strings.
 *
 * Not for direct use: use SouthAfricanIDValidator.
 *
 * @see https://en.wikipedia.org/wiki/Luhn_algorithm
 *
 * @psalm-pure
 */
final readonly class Luhn
{
    /**
     * Checks whether a digit string passes the Luhn checksum.
     *
     * Every second digit from the right is doubled, 9 is subtracted from results of 10 or more,
     * and the total must be divisible by 10.
     *
     * @param string $number The digits to check, check digit included.
     *
     * @return bool True if the checksum is valid, false otherwise or when the input has a non-digit.
     *
     * @pure
     */
    public static function isValid(string $number): bool
    {
        if (!ctype_digit($number)) {
            return false;
        }

        // The rightmost digit is the check digit, so doubling starts at the second position from the right.
        return (self::weightedSum($number, doubledRemainder: 1) % 10) === 0;
    }

    /**
     * Calculates the Luhn check digit for a digit string.
     *
     * @param string $payload The digits that precede the check digit.
     *
     * @return int The check digit (0-9).
     *
     * @pure
     */
    public static function checkDigit(string $payload): int
    {
        // The check digit will take the rightmost position, so the last payload digit is doubled.
        return (10 - (self::weightedSum($payload, doubledRemainder: 0) % 10)) % 10;
    }

    /**
     * Sums the digits from right to left, doubling each digit whose position has the given remainder modulo 2.
     *
     * @param string $digits           The digits to sum.
     * @param int    $doubledRemainder 0 to double the rightmost digit and every second one after it, 1 to start
     *                                 one position further left.
     *
     * @pure
     */
    private static function weightedSum(string $digits, int $doubledRemainder): int
    {
        $sum = 0;
        $reversed = strrev($digits);
        $length = strlen($reversed);

        for ($position = 0; $position < $length; $position++) {
            $digit = (int) $reversed[$position];

            if (($position % 2) === $doubledRemainder) {
                // Doubling 5 or more gives two digits, and their sum is the doubled value minus 9.
                $digit = $digit >= 5 ? ($digit * 2) - 9 : $digit * 2;
            }

            $sum += $digit;
        }

        return $sum;
    }
}
