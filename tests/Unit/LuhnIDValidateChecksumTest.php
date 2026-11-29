<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function str_split;
use function strlen;

/**
 * Verifies the Luhn checksum arithmetic that luhnIDValidate applies to ID numbers.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'luhnIDValidate')]
final class LuhnIDValidateChecksumTest extends TestCase
{
    /**
     * A valid ID number with one digit altered so that the checksum no longer matches.
     */
    private const string ALTERED_ID_NUMBER = '8701105022186';

    /**
     * Tests Luhn algorithm parity and digit logic.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function parityAndDigitLogic(): void
    {
        $idNumber = '8701105025086';
        // Here the 10th digit is 5, which when doubled gives 10.
        // Compute Luhn's checksum here without the specific ID logic, as the reference result.
        $parity = strlen($idNumber) % 2;
        $total = 0;

        foreach (str_split($idNumber) as $key => $digit) {
            $digit = (int) $digit;

            if (($key % 2) === $parity) {
                $digit *= 2;
            }

            if ($digit >= 10) {
                // Equivalent to splitting the digits and summing them.
                $digit -= 9;
            }

            $total += $digit;
        }

        $expected = ($total % 10) === 0;

        $this->assertSame(
            $expected,
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf('ID number %s should match the expected Luhn checksum validation result', $idNumber),
        );
    }

    /**
     * Tests the parity logic of the Luhn algorithm.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function parityLogic(): void
    {
        $idNumber = '8701105800085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "Valid ID should pass parity check: {$idNumber}",
        );

        $idNumberAltered = '8701105022186';
        // Try to change a number that would affect parity calculation.
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumberAltered),
            "Altered ID should fail parity check: {$idNumberAltered}",
        );
    }

    /**
     * Tests if ID numbers containing the digit five are correctly validated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function numberHavingFive(): void
    {
        $idNumber = '8701155022086';
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "ID with invalid checksum should fail: {$idNumber}",
        );
    }

    /**
     * Tests if the Luhn checksum logic works correctly when digits are incremented or decremented.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function totalIncrementDecrementLogic(): void
    {
        $idNumber = '8701105800085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "Original valid ID should pass: {$idNumber}",
        );

        $idNumberAltered = '8701105022087';
        // Altering the last digit should make the ID invalid.
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumberAltered),
            sprintf('ID with altered checksum digit should fail: %s (last digit changed)', $idNumberAltered),
        );
    }

    /**
     * Tests the parity logic of the Luhn algorithm.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function luhnParityLogic(): void
    {
        $idNumber = '8701105025086';
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "ID with incorrect Luhn checksum should fail: {$idNumber}",
        );
    }

    /**
     * Tests if the Luhn algorithm correctly splits double digits.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function luhnDoubleDigitSplit(): void
    {
        $idNumber = '8701105026086';
        // The 10th character when doubled becomes 12, which should be treated as 1 + 2
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf(
                "ID with digit that doubles to >9 should be handled correctly: %s (10th digit '6' doubles to 12 -> 1+2=3)",
                $idNumber,
            ),
        );
    }

    /**
     * Tests if altering a digit in the ID number makes it invalid.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function alterationMakesIdInvalid(): void
    {
        // Altering a single digit to make it invalid
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(self::ALTERED_ID_NUMBER),
            'Altered ID constant should fail validation: ' . self::ALTERED_ID_NUMBER,
        );
    }

    /**
     * Tests one valid and two invalid ID numbers whose checksum sums exercise the modulus check.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function luhnIdValidateWithMod5True(): void
    {
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8809260027087'),
            'Valid ID 8809260027087 should pass validation',
        );
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: '6804045679085'),
            'Invalid ID 6804045679085 should fail validation',
        );
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: '8806087993185'),
            'Invalid ID 8806087993185 should fail validation',
        );
    }
}
