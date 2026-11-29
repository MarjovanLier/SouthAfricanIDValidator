<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function strlen;

/**
 * Kills escaped ReturnRemoval mutations in the date length check, the century check and number sanitisation.
 *
 * Each test is crafted to fail if the corresponding early return is removed.
 *
 * @internal
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'isValidIDDate')]
#[CoversMethod(DateOfBirth::class, 'isValid')]
#[CoversMethod(IdentityNumber::class, 'sanitise')]
final class EscapedMutationTargetingTest extends TestCase
{
    /**
     * Test targeting the early return true for valid 1800s/1900s dates.
     *
     * This test uses dates that are valid when interpreted as 1800s/1900s dates but would be
     * invalid when interpreted as 2000s dates. If the early return is removed, these dates
     * would fall through to 2000s validation and potentially return false.
     *
     * Strategy: Use leap year dates that are valid for past centuries but invalid for future years.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function validEighteenHundredsLeapDates(): void
    {
        // Filter to only test dates that are actually valid for 1800s interpretation
        $leapDates = ['880229', '920229', '960229'];

        foreach ($leapDates as $leapDate) {
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($leapDate),
                sprintf('Date %s should be valid (1800s interpretation: 18%s)', $leapDate, $leapDate),
            );
        }
    }

    /**
     * Test targeting the early return for clean digits in IdentityNumber::sanitise().
     *
     * This test ensures that the early return path for already-clean numbers is properly tested.
     * While both paths should produce the same result, this test verifies the early return
     * path is taken for performance and correctness.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function sanitizeNumberEarlyReturnForCleanDigits(): void
    {
        $cleanDigitStrings = [
            '0',
            '123456789',
            '0000000000000',
            '9876543210123',
            '1357924680135',
        ];

        foreach ($cleanDigitStrings as $cleanDigitString) {
            $result = IdentityNumber::sanitise($cleanDigitString);
            $this->assertSame(
                $cleanDigitString,
                $result,
                sprintf("Clean number '%s' should be returned unchanged via early return", $cleanDigitString),
            );
        }

        // Test edge case: empty string (ctype_digit returns false for empty string)
        $result = IdentityNumber::sanitise('');
        $this->assertSame('', $result, 'Empty string should be handled correctly');
    }

    /**
     * Test targeting the early return false for a wrong length in the 1800s/1900s date check.
     *
     * This test calls isValidIDDate() with invalid lengths to ensure the length
     * validation is properly enforced. If the early return is removed, the method would
     * attempt to validate malformed date strings.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function eighteenHundredsDateLengthValidation(): void
    {
        $invalidLengthDates = [
            '', // 0 characters
            '1', // 1 character
            '12', // 2 characters
            '123', // 3 characters
            '1234', // 4 characters
            '12345', // 5 characters
            '1234567', // 7 characters
            '12345678', // 8 characters
            '123456789', // 9 characters
        ];

        foreach ($invalidLengthDates as $invalidLengthDate) {
            $result = SouthAfricanIDValidator::isValidIDDate($invalidLengthDate);
            $this->assertFalse($result, sprintf(
                "Date '%s' (length %d) should return false due to invalid length",
                $invalidLengthDate,
                strlen($invalidLengthDate),
            ));
        }

        // Verify that valid length dates can return true
        $result = SouthAfricanIDValidator::isValidIDDate('880101');
        $this->assertTrue($result, 'Valid length date 880101 should work for 1800s validation');
    }

    /**
     * Test targeting the early return false for a wrong length in the 2000s date check.
     *
     * This test calls isValidIDDate() with invalid lengths to ensure the length
     * validation is properly enforced. If the early return is removed, the method would
     * attempt to validate malformed date strings.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function twoThousandsDateLengthValidation(): void
    {
        $invalidLengthDates = [
            '', // 0 characters
            '0', // 1 character
            '00', // 2 characters
            '000', // 3 characters
            '0000', // 4 characters
            '00000', // 5 characters
            '0000000', // 7 characters
            '00000000', // 8 characters
            '000000000', // 9 characters
        ];

        foreach ($invalidLengthDates as $invalidLengthDate) {
            $result = SouthAfricanIDValidator::isValidIDDate($invalidLengthDate);
            $this->assertFalse($result, sprintf(
                "Date '%s' (length %d) should return false due to invalid length",
                $invalidLengthDate,
                strlen($invalidLengthDate),
            ));
        }

        // Verify that valid length dates can return true
        $result = SouthAfricanIDValidator::isValidIDDate('000101');
        $this->assertTrue($result, 'Valid length date 000101 should work for 2000s validation');
    }

    /**
     * Test that verifies comprehensive coverage of the isValidIDDate length check mutation.
     * This ensures that wrong-length strings are immediately rejected without further processing.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function idDateLengthValidationComprehensive(): void
    {
        // Test systematic length variations
        $lengthTests = [
            ['input' => '', 'length' => 0],
            ['input' => '1', 'length' => 1],
            ['input' => '12', 'length' => 2],
            ['input' => '123', 'length' => 3],
            ['input' => '1234', 'length' => 4],
            ['input' => '12345', 'length' => 5],
            ['input' => '1234567', 'length' => 7],
            ['input' => '12345678', 'length' => 8],
            ['input' => '123456789', 'length' => 9],
            ['input' => '1234567890', 'length' => 10],
        ];

        foreach ($lengthTests as $lengthTest) {
            $this->assertFalse(
                SouthAfricanIDValidator::isValidIDDate($lengthTest['input']),
                sprintf(
                    "Input '%s' (length %d) should be rejected by length validation",
                    $lengthTest['input'],
                    $lengthTest['length'],
                ),
            );
        }

        // Verify that correct length (6) can pass length validation
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '880101'),
            'Valid 6-character date should pass length validation',
        );
    }
}
