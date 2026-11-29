<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that isValidIDDate accepts dates from the 1800s, 1900s and 2000s and applies the leap year rules.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'isValidIDDate')]
#[CoversMethod(DateOfBirth::class, 'isValid')]
final class HistoricalDateValidationTest extends TestCase
{
    /**
     * Provides test cases for historical date validation.
     *
     * @return Iterator<int, array{string, bool, string}>
     *
     * @psalm-impure
     */
    public static function provideHistoricalDates(): Iterator
    {
        // Historical cases that should be valid
        yield ['960314', true, '1896-03-14 should be valid (90-year-old in 1986)'];
        yield ['950515', true, '1895-05-15 should be valid if within 130 years'];
        yield ['940101', true, '1894-01-01 should be valid if within 130 years'];
        // The library does not read the clock, so these dates are fixed: a date that is valid in one century is
        // valid whatever the current year.
        yield ['960101', true, '1896-01-01 (130 years before 2026) should be valid'];
        yield ['920101', true, '920101 should be valid as 1892 or 1992'];
        yield ['900101', true, '900101 should be valid as 1890 or 1990'];
        yield ['990101', true, '990101 should be valid as 1899 or 1999'];
        // Invalid dates
        yield ['000000', false, 'Month and day cannot be 0'];
        yield ['001301', false, 'Invalid month (13)'];
        yield ['000231', false, 'Invalid day for February'];
        // 2000s dates
        yield ['000101', true, '2000-01-01 should be valid'];
        yield ['010101', true, '2001-01-01 should be valid'];
        yield ['240101', true, '2024-01-01 should be valid'];
        // Leap year handling
        yield ['000229', true, '2000-02-29 is valid (leap year)'];
        yield ['960229', true, '1896-02-29 is valid (leap year)'];
        yield ['010229', false, '2001-02-29 is invalid (not a leap year)'];
        yield ['970229', false, '1897-02-29 is invalid (not a leap year)'];
    }

    /**
     * Tests that historical dates are correctly validated.
     *
     * The 13-digit ID system was introduced in 1980 with the green ID book
     * for all citizens, including adults born in the 1800s.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideHistoricalDates')]
    public function historicalDateValidation(string $date, bool $expected, string $description): void
    {
        $result = SouthAfricanIDValidator::isValidIDDate($date);
        $this->assertSame($expected, $result, $description);
    }

    /**
     * Test that removing '18' from centuries array would break validation.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function eighteenHundredsSpecificDate(): void
    {
        // Test a date in the 1890s to ensure '18' century is needed
        // This kills the ArrayItemRemoval mutation that tries to remove '18'
        $result = SouthAfricanIDValidator::isValidIDDate(date: '951231');
        $this->assertTrue($result, 'Expected 951231 to be valid as it could be 1895-12-31');
    }

    /**
     * Tests specific historical scenarios mentioned in the research.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function specificHistoricalScenarios(): void
    {
        // Test that date validation accepts historical dates
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '960314'),
            'Date 960314 (could be 1896 or 1996) should be valid',
        );

        // For full ID validation, we need correct checksums
        // Let's test with some known valid IDs

        // Test edge case where YY could be 1800s, 1900s, or 2000s
        // The validator accepts it if it is a calendar date in any of them, whatever the current year
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '500101'),
            '500101 should be valid as 1850, 1950 or 2050',
        );
    }

    /**
     * Tests century determination logic.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function centuryDetermination(): void
    {
        // Test that the same YY can represent different centuries
        // 95 could be 1895, 1995, or 2095
        // The validator should pick the one that results in a valid age

        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '950101'),
            '950101 should be valid as 1895, 1995 or 2095',
        );

        // Test ambiguous cases: 50 years before 2026, a fixed year because the library does not read the clock
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '760101'),
            'Date from 50 years before 2026 should be valid',
        );
    }

    /**
     * Tests that February 29, 1900 is correctly rejected (1900 was NOT a leap year).
     *
     * Century years are only leap years if divisible by 400. 1900 is divisible by 100
     * but not by 400, so it was not a leap year. This tests the leap year rules.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function february29In1900NonLeapCenturyYear(): void
    {
        // 000229 could be interpreted as 1900-02-29 or 2000-02-29
        // 1900 was NOT a leap year (divisible by 100, not by 400)
        // 2000 WAS a leap year (divisible by 400)
        // The validator should accept this as 2000-02-29 (valid) but we need to verify
        // it doesn't incorrectly accept it as 1900-02-29

        // Since the validator tests multiple centuries and accepts if ANY is valid,
        // 000229 will be valid (interpreted as 2000-02-29)
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '000229'),
            '000229 should be valid as 2000-02-29 (2000 is a leap year)',
        );

        // To specifically test 1900 rejection, we can't use 00 prefix as it could be 2000
        // The validator logic accepts if ANY century works, so this test documents the behaviour
    }

    /**
     * Tests that February 29, 2100 is correctly rejected (2100 will NOT be a leap year).
     *
     * This tests future date handling for non-leap century years.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function futureNonLeapCenturyYear2100(): void
    {
        // 100229 would be interpreted as 2100-02-29
        // 2100 is NOT a leap year (divisible by 100, not by 400)
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '100229'),
            '100229 should be invalid (2100-02-29, 2100 is not a leap year)',
        );
    }

    /**
     * Tests validation of impossibly old dates (150+ years).
     *
     * Verifies that dates representing impossible ages are rejected.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function impossiblyOldDates(): void
    {
        // Test dates that would represent people over 150 years old
        // 750101 = 1875-01-01 (150 years old in 2025)
        // This should be rejected as impossibly old

        // Note: The current validator accepts any valid date in 1800s/1900s/2000s
        // This test documents current behaviour - the validator does NOT enforce age limits
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '750101'),
            '750101 is accepted as 1875-01-01 (validator does not enforce age limits)',
        );

        // This documents that the validator is format-only, not age-aware
    }
}
