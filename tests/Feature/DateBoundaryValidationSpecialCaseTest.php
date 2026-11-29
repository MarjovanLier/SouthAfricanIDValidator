<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Date boundary tests for leap years, centuries, malformed dates and dates inside full ID numbers.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(DateOfBirth::class)]
#[CoversClass(IdentityNumber::class)]
final class DateBoundaryValidationSpecialCaseTest extends TestCase
{
    /**
     * Tests leap year February 29 across different centuries.
     *
     * Year 00 is a leap year in 2000 but NOT in 1900. Since the validator
     * accepts a date if it is valid in any century, Feb 29 with year 00
     * should be valid (valid in 2000).
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function leapYearFebruaryBoundaries(): void
    {
        // Year 00: leap in 1800? No. Leap in 1900? No. Leap in 2000? Yes.
        // So 000229 should be valid.
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '000229'),
            'Year 00 Feb 29 should be valid (2000 is a leap year)',
        );

        // Year 04: leap in all centuries (1804, 1904, 2004)
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '040229'),
            'Year 04 Feb 29 should be valid (divisible by 4 is leap)',
        );

        // Year 01: not a leap year in any century
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '010229'),
            'Year 01 Feb 29 should be invalid (not a leap year)',
        );

        // February 28 is always valid for any year
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '010228'),
            'Year 01 Feb 28 should always be valid',
        );

        // February 30 is never valid
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '000230'),
            'Feb 30 should never be valid, even in leap years',
        );
    }

    /**
     * Provides century boundary year cases.
     *
     * @return Iterator<string, array{date: string, valid: bool, description: string}>
     *
     * @psalm-impure
     */
    public static function centuryBoundaryProvider(): Iterator
    {
        yield 'year 00 Jan 01' => [
            'date' => '000101',
            'valid' => true,
            'description' => 'Year 00 is valid in 1800, 1900, and 2000',
        ];
        yield 'year 50 Jun 15' => [
            'date' => '500615',
            'valid' => true,
            'description' => 'Year 50 mid-century should be valid',
        ];
        yield 'year 99 Dec 31' => [
            'date' => '991231',
            'valid' => true,
            'description' => 'Year 99 end of year should be valid',
        ];
        yield 'year 99 Jan 01' => [
            'date' => '990101',
            'valid' => true,
            'description' => 'Year 99 start of year should be valid',
        ];
    }

    /**
     * Tests century boundary years.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('centuryBoundaryProvider')]
    public function centuryBoundaries(string $date, bool $valid, string $description): void
    {
        $this->assertSame($valid, SouthAfricanIDValidator::isValidIDDate($date), $description);
    }

    /**
     * Tests that date validation integrates correctly with full ID validation.
     *
     * Ensures that an ID with an invalid date fails luhnIDValidate even if
     * the Luhn checksum would otherwise be correct.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function dateValidationInFullIdContext(): void
    {
        // ID with invalid date (month 13): 9513015000080
        // Even if checksum were correct, the date should cause rejection
        $invalidDateId = '9513015000080';

        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($invalidDateId),
            'Full ID validation must reject IDs with invalid dates',
        );

        // ID with invalid day (Feb 30): 9502305000080
        $invalidDayId = '9502305000080';

        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($invalidDayId),
            'Full ID validation must reject Feb 30',
        );
    }

    /**
     * Tests date extraction returns null for IDs with invalid dates.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function dateExtractionForInvalidDates(): void
    {
        // 13-digit string with invalid date (month 00)
        $invalidMonth = '9500015000080';
        $this->assertNull(
            SouthAfricanIDValidator::extractDateComponents($invalidMonth),
            'extractDateComponents should return null for month 00',
        );

        // 13-digit string with invalid date (day 00)
        $invalidDay = '9501005000080';
        $this->assertNull(
            SouthAfricanIDValidator::extractDateComponents($invalidDay),
            'extractDateComponents should return null for day 00',
        );
    }

    /**
     * Tests non-digit and malformed date strings.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function malformedDateStrings(): void
    {
        // Too short
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '95011'));

        // Too long
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '9501011'));

        // Empty string
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: ''));

        // Non-digit characters
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '95ab01'));

        // Spaces
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: ' 95011'));
    }
}
