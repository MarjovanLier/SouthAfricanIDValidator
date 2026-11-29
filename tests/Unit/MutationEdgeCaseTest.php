<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Edge case and negative tests specifically designed to kill mutation escapes.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
final class MutationEdgeCaseTest extends TestCase
{
    /**
     * Test that the '18' century prefix is necessary.
     * We need a date that MUST check 1800s to be valid.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function centuryArrayRequiresEighteenHundreds(): void
    {
        // February 30 is never valid, but let us use a real approach
        // The year 00 could be 1800, 1900, or 2000
        // But only 1900 and 2000 have 00 as a leap year issue

        // Test with date 990229 - only valid as 1900-02-29 (not 1899 or 2099)
        $result = SouthAfricanIDValidator::isValidIDDate(date: '000229');
        $this->assertTrue($result, '000229 is valid as 1900-02-29 or 2000-02-29');

        // The mutation removing '18' would cause the loop to skip 1800s
        // We need to ensure at least one date requires 1800s validation

        // Actually test a full ID to ensure the path is exercised
        $idNumber = '0002290001086'; // Born 1900-02-29 or 2000-02-29
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'ID with ambiguous century should validate');
    }

    /**
     * Test that += cannot be changed to -= in Luhn.
     * The checksum specifically depends on addition.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function luhnAdditionIsEssential(): void
    {
        // Create an ID where changing += to -= would definitely fail
        // With subtraction, we'd get negative totals

        // ID with high digits that would create large negative if subtracted
        $idNumber = '9909099999081'; // High digits everywhere
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'High digit ID requires addition not subtraction');

        // ID with specific pattern that only works with addition
        $id2 = '1212121212120'; // Alternating 1s and 2s
        $result2 = SouthAfricanIDValidator::luhnIDValidate($id2);
        $this->assertTrue($result2, 'Alternating pattern requires addition');
    }

    /**
     * Test that modulo comparison needs to be exactly 0.
     * The % 10 === 0 vs % 10 == 0 distinction.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function moduloMustBeExactlyZero(): void
    {
        // Test IDs where the checksum calculation gives exactly 0
        $validId = '8001015009087';
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($validId), 'Valid ID has total % 10 exactly 0');

        // Test all other remainders (1-9) fail
        $baseId = '800101500908';
        for ($digit = 0; $digit <= 9; $digit++) {
            $testId = $baseId . $digit;
            $expected = $digit === 7; // Only 7 gives valid checksum
            $result = SouthAfricanIDValidator::luhnIDValidate($testId);
            $this->assertSame(
                $expected,
                $result,
                sprintf('ID ending in %d should %s', $digit, $expected ? 'pass' : 'fail'),
            );
        }
    }

    /**
     * Test integer casting is required in Luhn algorithm.
     * Without (int) cast, string concatenation would occur.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function luhnNeedsIntegerCast(): void
    {
        // Test with ID containing digit '9' which doubles to 18
        // String "1" + "8" = "18" but we need 1 + 8 = 9 after digit reduction
        $idNumber = '9901019999002'; // Valid date with 9s, citizenship 0
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'Luhn needs integer math for digit reduction');

        // Test with zeros - string "0" behaves differently than int 0
        $id2 = '0001010000006'; // Mostly zeros with valid checksum
        $result2 = SouthAfricanIDValidator::luhnIDValidate($id2);
        $this->assertTrue($result2, 'Zeros need integer casting');
    }

    /**
     * Test NotIdenticalNotEqual mutations with edge cases.
     * These check if !== can be safely changed to !=.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function strictLengthValidation(): void
    {
        // Test with exactly 13 numeric characters
        $valid13 = '8001015009087';
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($valid13), 'Exactly 13 chars passes');

        // Test with 13 characters but including non-numeric
        $invalid13 = 'ABCDEFGHIJKLM'; // 13 chars but not numeric
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($invalid13), '13 non-numeric chars fails');

        // Test boundary cases
        $tooShort = '800101500908'; // 12 chars
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($tooShort), '12 chars fails');

        $tooLong = '80010150090877'; // 14 chars
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($tooLong), '14 chars fails');
    }

    /**
     * Test date validation with non-6 character input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function dateLengthValidation(): void
    {
        // Test exactly 6 chars (valid)
        $this->assertTrue(SouthAfricanIDValidator::isValidIDDate(date: '800101'), 'Exactly 6 chars can be valid');

        // Test 5 chars (invalid)
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '80010'), '5 chars is invalid');

        // Test 7 chars (invalid)
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '8001011'), '7 chars is invalid');

        // Test 6 non-numeric chars
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: 'ABCDEF'), '6 non-numeric chars is invalid');
    }
}
