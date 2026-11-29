<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator;

use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\Internal\Luhn;

use function in_array;
use function is_string;
use function substr;

/**
 * This class validates South African ID numbers.
 *
 * A South African ID is a 13-digit number adhering to the format: YYMMDDSSSSCAZ.
 * The 13-digit ID system was introduced with the green ID book in 1980,
 * replacing the 9-digit system used in the blue "Book of Life" (1972-1979).
 *
 * The format comprises the following components:
 * - YYMMDD (positions 1-6): Represents the date of birth.
 * - S (positions 7-10): Indicates gender.
 *     Values between 0-4 denote a female, and values between 5-9 denote a male.
 * - C (position 11): Signifies citizenship status.
 *     '0' for a South African citizen, '1' for a permanent resident, and '2' for a refugee.
 * - A (position 12): A race indicator, discontinued after the late 1980s but still must be 0-9.
 * - Z (position 13): A checksum digit, verified using the Luhn algorithm.
 *
 * The ID number validation rules include:
 * - Correct length of the ID number.
 * - Validity of the date part of the ID number.
 * - Compliance of the 11th character with citizenship status rules.
 * - Validity of the 12th character (race).
 * - Passing the Luhn algorithm check.
 *
 * For further information, visit: https://en.wikipedia.org/wiki/South_African_identity_card
 *
 * @api
 */
final readonly class SouthAfricanIDValidator
{
    /**
     * Validates a South African ID number based on its structural and contextual criteria.
     *
     * The South African ID number is a 13-digit sequence following the format: YYMMDDSSSSCAZ.
     *
     * Breakdown:
     * - YYMMDD (positions 1-6): Date of birth
     * - SSSS (positions 7-10): Gender (0000-4999 for females, 5000-9999 for males)
     * - C (position 11): Citizenship status:
     *   - 0: South African citizen
     *   - 1: Permanent resident
     *   - 2: Refugee
     * - A (position 12): Race indicator (deprecated since late 1980s):
     *   - 0: White
     *   - 1: Cape Coloured
     *   - 2: Malay
     *   - 3: Griqua
     *   - 4: Chinese
     *   - 5: Indian
     *   - 6: Other Asian
     *   - 7: Other Coloured
     *   - 8: Generic category used post-1994
     *   - 9: Not clearly documented, but found in some references
     * - Z (position 13): Checksum digit (Luhn algorithm)
     *
     * Historical context:
     * The 13-digit ID system was introduced with the green ID book in 1980, and was
     * issued to all citizens including adults. The system replaced the 9-digit format
     * used in the blue "Book of Life" (1972-1979). A 90-year-old in 1986 would have
     * an ID starting with "96" representing birth year 1896.
     *
     * Validation process:
     * 1. Removes non-numeric characters from input
     * 2. Checks length is exactly 13 digits
     * 3. Validates citizenship digit (0, 1, or 2)
     * 4. Validates date of birth:
     *    - Must be a valid calendar date
     *    - Tests three possible centuries (1800s, 1900s, 2000s)
     *    - Cannot determine actual age or future dates due to 2-digit year limitation
     * 5. Validates race indicator (must be 0-9)
     * 6. Validates Luhn checksum
     *
     * Return values:
     * - true: The ID number is completely valid
     * - false: Structural issues (wrong length, invalid date, invalid race indicator,
     *          or failed checksum)
     * - null: Invalid citizenship digit (not 0, 1, or 2). This special case is
     *         maintained for backward compatibility.
     *
     * Note: The null return for invalid citizenship is a legacy behaviour. Consider
     * it as a specific type of validation failure rather than an absence of result.
     *
     * @param string $number The South African ID number to validate (may contain formatting).
     *
     * @return bool|null True if valid, false if structurally invalid, null if citizenship invalid.
     * @see    https://en.wikipedia.org/wiki/South_African_identity_card
     */
    public static function luhnIDValidate(string $number): ?bool
    {
        $identityNumber = IdentityNumber::fromInput($number);

        if ($identityNumber === null) {
            return false;
        }

        return $identityNumber->validate();
    }

    /**
     * Validates the date part of a South African ID number.
     *
     * This checks if the YYMMDD date string is a valid date. The 13-digit ID
     * system was introduced in 1980 with the green ID book, and adults of all
     * ages received IDs, including those born in the 1800s.
     *
     * For a date to be valid:
     * - Must be exactly 6 characters long
     * - Must contain only digits
     * - Must represent a valid calendar date
     *
     * Century determination:
     * - Tests three possible centuries: 1800s, 1900s, and 2000s
     * - Since we only have YY (not YYYY), we cannot determine the actual century
     * - We accept any YY that forms a valid date in at least one century
     * - The 13-digit ID system was introduced in 1980 and included people born in the 1800s
     *
     * @param string $date The date part of the ID, in YYMMDD format.
     *
     * @return bool True if the date is valid and within acceptable range, false otherwise.
     */
    public static function isValidIDDate(string $date): bool
    {
        return DateOfBirth::isValid($date);
    }

    /**
     * Converts a legacy South African ID to modern format.
     *
     * Changes the race indicator (position 12) from legacy values (0-7) to a
     * modern indicator (8 or 9) and recalculates the checksum.
     *
     * Historical context:
     * The Identification Act of 1986 initiated the removal of racial criteria
     * from identity numbers, signalling a move away from the apartheid system.
     * Following this legislative change, old ID numbers were reissued, and all
     * new numbers were generated without racial identifiers.
     *
     * Legacy race indicators (0-7) were used during the apartheid era:
     * - 0: White
     * - 1: Cape Coloured
     * - 2: Malay
     * - 3: Griqua
     * - 4: Chinese
     * - 5: Indian
     * - 6: Other Asian
     * - 7: Other Coloured
     *
     * Modern indicators (8-9) are used post-apartheid:
     * - 8: Generic category (standard modern format, default)
     * - 9: Alternative indicator (used administratively to prevent duplicates)
     *
     * @param string $legacyId         The legacy SA ID number to convert.
     * @param int    $modernIndicator  The modern race indicator to use (8 or 9, defaults to 8).
     *
     * @return string|null The modernised ID with the specified race indicator, or null if input is invalid.
     */
    public static function convertLegacyToModern(string $legacyId, int $modernIndicator = 8): ?string
    {
        // Null (an invalid citizenship digit) counts as invalid.
        $isValid = self::luhnIDValidate($legacyId) === true;

        if (!$isValid || !in_array($modernIndicator, [8, 9], strict: true)) {
            return null;
        }

        // The digit positions read the raw input, as this method always has, so a formatting character can be
        // there.
        $isLegacy = RaceIndicator::fromDigit($legacyId[11])?->isLegacy() === true;

        if (!$isLegacy) {
            return $legacyId;
        }

        $modernId = substr($legacyId, offset: 0, length: 11) . $modernIndicator;

        return $modernId . Luhn::checkDigit($modernId);
    }

    /**
     * Extracts comprehensive information from a South African ID number.
     *
     * Returns an IDValidationResult DTO containing all extractable components from the ID.
     * The DTO implements ArrayAccess for backwards compatibility with array syntax.
     * Note: The century cannot be definitively determined from the ID alone
     * as it only contains a 2-digit year.
     *
     * @param string $idNumber The South African ID number to analyse.
     *
     * @return IDValidationResult The validation result as a type-safe DTO.
     */
    public static function extractInfo(string $idNumber): IDValidationResult
    {
        $identityNumber = IdentityNumber::fromInput($idNumber);

        if ($identityNumber === null) {
            return IDValidationResult::invalid();
        }

        // Null (an invalid citizenship digit) counts as invalid.
        $isValid = $identityNumber->validate() === true;

        if (!$isValid) {
            return IDValidationResult::invalid();
        }

        return new IDValidationResult(
            valid: true,
            dateComponents: $identityNumber->dateComponents(),
            gender: $identityNumber->gender(),
            citizenship: $identityNumber->citizenship(),
            raceIndicator: $identityNumber->raceIndicator(),
        );
    }

    /**
     * Extracts date components from a South African ID number.
     *
     * Returns the year (2-digit), month, and day from the ID.
     * Note: Century cannot be determined from the 2-digit year alone.
     *
     * @param string $idNumber The South African ID number (must be 13 digits).
     *
     * @return array{year: string, month: string, day: string}|null Date components or null if invalid.
     */
    public static function extractDateComponents(string $idNumber): ?array
    {
        return IdentityNumber::fromInput($idNumber)?->dateComponents()?->toArray();
    }

    /**
     * Extracts gender from a South African ID number.
     *
     * The sequence number (positions 7-10) indicates gender:
     * - 0000-4999: Female
     * - 5000-9999: Male
     *
     * @param string $idNumber The South African ID number (must be 13 digits).
     *
     * @return null|string 'female', 'male', or null if invalid.
     *
     * @psalm-pure
     */
    public static function extractGender(string $idNumber): ?string
    {
        $identityNumber = IdentityNumber::fromInput($idNumber);

        if ($identityNumber === null) {
            return null;
        }

        return $identityNumber->gender()->value;
    }

    /**
     * Extracts citizenship status from a South African ID number.
     *
     * The 11th digit indicates citizenship:
     * - 0: South African citizen
     * - 1: Permanent resident
     * - 2: Refugee
     *
     * @param string $idNumber The South African ID number (must be 13 digits).
     *
     * @return null|string Citizenship status or null if invalid.
     *
     * @psalm-pure
     */
    public static function extractCitizenship(string $idNumber): ?string
    {
        return IdentityNumber::fromInput($idNumber)?->citizenship()?->value;
    }

    /**
     * Checks if a South African ID number uses the legacy format.
     *
     * Legacy IDs have race indicators 0-7 in position 12.
     * Modern IDs use 8 or 9 in this position.
     *
     * @param string $idNumber The South African ID number to check.
     *
     * @return bool True if legacy format (race indicators 0-7), false otherwise.
     *
     * @psalm-pure
     */
    public static function isLegacyID(string $idNumber): bool
    {
        $identityNumber = IdentityNumber::fromInput($idNumber);

        if ($identityNumber === null) {
            return false;
        }

        return $identityNumber->raceIndicator()->isLegacy();
    }

    /**
     * Batch validates multiple South African ID numbers.
     *
     * Processes an array of ID numbers and returns their validation status.
     *
     * @param array<int|string, scalar> $idNumbers Array of ID numbers to validate.
     *
     * @return array<int|string, bool|null> Array keyed by ID number with validation results. PHP stores an
     *                                       all-digit ID number key as an int.
     */
    public static function batchValidate(array $idNumbers): array
    {
        $results = [];

        foreach ($idNumbers as $idNumber) {
            if (!is_string($idNumber)) {
                continue;
            }

            $results[$idNumber] = self::luhnIDValidate($idNumber);
        }

        return $results;
    }

    /**
     * Checks if two South African IDs would be duplicates.
     *
     * Two IDs are potential duplicates if they share the same first 11 digits
     * (date, sequence, citizenship). Such cases require using digit 9 instead
     * of 8 in position 12 to differentiate them.
     *
     * @param string $id1 First South African ID number.
     * @param string $id2 Second South African ID number.
     *
     * @return bool True if they share the same first 11 digits, false otherwise.
     *
     * @psalm-pure
     */
    public static function wouldBeDuplicates(string $id1, string $id2): bool
    {
        return IdentityNumber::fromInput($id1)?->sharesFirstElevenDigitsWith(IdentityNumber::fromInput($id2)) === true;
    }
}
