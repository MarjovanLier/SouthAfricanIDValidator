<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Internal;

use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;

use function str_starts_with;
use function strlen;
use function substr;

/**
 * A sanitised 13-digit South African ID number (YYMMDDSSSSCAZ) and the fields it encodes.
 *
 * Not for direct use: use SouthAfricanIDValidator.
 */
final readonly class IdentityNumber
{
    /**
     * @param string $digits Exactly 13 digits.
     *
     * @phpstan-pure
     */
    private function __construct(
        private string $digits,
    ) {}

    /**
     * Removes all non-digit characters from an input string.
     *
     * @param string $input The input to clean, which may contain spaces, hyphens or other formatting.
     *
     * @return string The digits of the input, in order, or an empty string when it has none.
     *
     * @psalm-pure
     */
    public static function sanitise(string $input): string
    {
        $digits = '';
        $length = strlen($input);

        // Byte by byte, so a multibyte character can never yield a digit.
        for ($position = 0; $position < $length; $position++) {
            $byte = $input[$position];

            if ($byte >= '0' && $byte <= '9') {
                $digits .= $byte;
            }
        }

        return $digits;
    }

    /**
     * Creates an identity number from user input.
     *
     * @param string $input The ID number, which may contain formatting.
     *
     * @return self|null Null when the input does not hold exactly 13 digits.
     *
     * @psalm-pure
     */
    public static function fromInput(string $input): ?self
    {
        $digits = self::sanitise($input);

        return match (strlen($digits)) {
            13 => new self($digits),
            default => null,
        };
    }

    /**
     * Validates the citizenship digit, the date of birth and the Luhn checksum.
     *
     * @return bool|null True if valid, false if the date or checksum is invalid, null if the citizenship digit is
     *                   invalid (kept for backwards compatibility).
     */
    public function validate(): ?bool
    {
        if ($this->citizenship() === null) {
            return null;
        }

        return DateOfBirth::isValid(substr($this->digits, offset: 0, length: 6)) && Luhn::isValid($this->digits);
    }

    /**
     * Returns the year, month and day digits when they form a valid date.
     */
    public function dateComponents(): ?DateComponents
    {
        $isValidDate = DateOfBirth::isValid(substr($this->digits, offset: 0, length: 6));

        if (!$isValidDate) {
            return null;
        }

        return new DateComponents(
            year: substr($this->digits, offset: 0, length: 2),
            month: substr($this->digits, offset: 2, length: 2),
            day: substr($this->digits, offset: 4, length: 2),
        );
    }

    /**
     * Returns the gender that the sequence number (positions 7-10) encodes.
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function gender(): Gender
    {
        return Gender::fromSequenceNumber((int) substr($this->digits, offset: 6, length: 4));
    }

    /**
     * Returns the citizenship status that the 11th digit encodes, or null for an unknown digit.
     *
     * @mutation-free
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function citizenship(): ?Citizenship
    {
        return Citizenship::fromDigit($this->digits[10]);
    }

    /**
     * Returns the race indicator that the 12th digit encodes.
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function raceIndicator(): RaceIndicator
    {
        // fromDigit() returns null only for a non-digit and every position here holds a digit, so the fallback
        // never applies. It narrows the type for the callers.
        return RaceIndicator::fromDigit($this->digits[11]) ?? RaceIndicator::Unknown;
    }

    /**
     * Checks whether both numbers share the first 11 digits (date, sequence and citizenship).
     *
     * @param self|null $other The number to compare with, or null when it was not a 13-digit number.
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function sharesFirstElevenDigitsWith(?self $other): bool
    {
        if ($other === null) {
            return false;
        }

        return str_starts_with($this->digits, substr($other->digits, offset: 0, length: 11));
    }
}
