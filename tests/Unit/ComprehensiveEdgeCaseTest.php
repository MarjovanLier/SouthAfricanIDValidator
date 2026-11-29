<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function date;
use function date_create;
use function sprintf;
use function strlen;

/**
 * Comprehensive edge case testing for South African ID validation
 * Tests the date boundary conditions and edge cases discovered through analysis
 */
final class ComprehensiveEdgeCaseTest extends TestCase
{
    /**
     * Test century boundary cases where YY could represent multiple centuries
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function centuryBoundaryValidation(): void
    {
        // Year 99 - could be 1899 or 1999
        $prefix = '991231500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 99 on 31 December must validate (could be 1899 or 1999)',
        );
        $prefix = '990101500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 99 on 1 January must validate (could be 1899 or 1999)',
        );

        // Year 00 - could be 1900 or 2000
        $prefix = '000101000000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 00 on 1 January must validate (could be 1900 or 2000)',
        );
        $prefix = '001231000000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 00 on 31 December must validate (could be 1900 or 2000)',
        );

        // Current year boundary
        $currentYear = date(format: 'y');
        $prefix1 = "{$currentYear}0101500000";
        $prefix2 = "{$currentYear}1231500000";
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix1 . self::checkDigitFor($prefix1)),
            sprintf('ID with current year %s on 1 January must validate', $currentYear),
        );
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix2 . self::checkDigitFor($prefix2)),
            sprintf('ID with current year %s on 31 December must validate', $currentYear),
        );
    }

    /**
     * Test leap year handling including century leap year rules
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function leapYearValidation(): void
    {
        // 2000 was a leap year (divisible by 400)
        $prefix = '000229500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 2000 must validate (leap year divisible by 400)',
        );

        // Regular leap years
        $prefix = '960229500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 1996 must validate (regular leap year)',
        );
        $prefix = '040229500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 2004 must validate (regular leap year)',
        );
        $prefix = '200229500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 2020 must validate (regular leap year)',
        );

        // Non-leap years should fail on Feb 29
        $prefix = '010229500000';
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 2001 must fail validation (not a leap year)',
        );
        $prefix = '030229500000';
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 29 February 2003 must fail validation (not a leap year)',
        );
    }

    /**
     * Test month boundary dates
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function monthBoundaryDates(): void
    {
        // 31-day months
        $prefix = '900131500000'; // Jan 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 January must be recognised as valid date',
        );
        $prefix = '900331500000'; // Mar 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 March must be recognised as valid date',
        );
        $prefix = '900531500000'; // May 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 May must be recognised as valid date',
        );
        $prefix = '900731500000'; // Jul 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 July must be recognised as valid date',
        );
        $prefix = '900831500000'; // Aug 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 August must be recognised as valid date',
        );
        $prefix = '901031500000'; // Oct 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 October must be recognised as valid date',
        );
        $prefix = '901231500000'; // Dec 31
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 December must be recognised as valid date',
        );

        // 30-day months
        $prefix = '900430500000'; // Apr 30
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 30 April must be recognised as valid date',
        );
        $prefix = '900630500000'; // Jun 30
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 30 June must be recognised as valid date',
        );
        $prefix = '900930500000'; // Sep 30
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 30 September must be recognised as valid date',
        );
        $prefix = '901130500000'; // Nov 30
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 30 November must be recognised as valid date',
        );

        // Invalid dates
        $prefix = '900431500000'; // Apr 31
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 April must fail validation as April only has 30 days',
        );
        $prefix = '900631500000'; // Jun 31
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 June must fail validation as June only has 30 days',
        );
        $prefix = '900931500000'; // Sep 31
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 September must fail validation as September only has 30 days',
        );
        $prefix = '901131500000'; // Nov 31
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with 31 November must fail validation as November only has 30 days',
        );
    }

    /**
     * Test historical dates that could be from 1800s
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function historicalDates(): void
    {
        // IDs that could be from 1800s (based on age validation)
        $prefix = '950524500000'; // Could be 1895
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 95 must be recognised as valid (could represent 1895 or 1995)',
        );
        $prefix = '960101500000'; // Could be 1896 or 1996
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 96 must be recognised as valid (could represent 1896 or 1996)',
        );
        $prefix = '970101500000'; // Could be 1897 or 1997
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with year 97 must be recognised as valid (could represent 1897 or 1997)',
        );
    }

    /**
     * Test invalid date components
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function invalidDateComponents(): void
    {
        // Invalid months
        $prefix = '900001500000'; // Month 00
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with month 00 must fail validation as months range from 01 to 12',
        );
        $prefix = '901301500000'; // Month 13
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with month 13 must fail validation as months range from 01 to 12',
        );

        // Invalid days
        $prefix = '900100500000'; // Day 00
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with day 00 must fail validation as days start from 01',
        );
        $prefix = '900132500000'; // Day 32
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix)),
            'ID with day 32 must fail validation as no month has 32 days',
        );
    }

    /**
     * Test future date handling
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function futureDateHandling(): void
    {
        // Generate a future date ID
        $tomorrow = date_create(datetime: 'tomorrow');
        $this->assertNotFalse($tomorrow, 'The relative date "tomorrow" must be parsed');
        $year = $tomorrow->format(format: 'y');
        $month = $tomorrow->format(format: 'm');
        $day = $tomorrow->format(format: 'd');

        $prefix = "{$year}{$month}{$day}500000";

        // Future dates might be interpreted as past dates from another century
        // So we cannot definitively say they should fail
        $result = SouthAfricanIDValidator::luhnIDValidate($prefix . self::checkDigitFor($prefix));
        $this->assertIsBool($result, sprintf(
            'ID with future date %s must return boolean result, not null, as it could be interpreted as a past century date',
            $year . $month . $day,
        )); // Should return true or false, not null
    }

    /**
     * Helper method to calculate the Luhn check digit that makes a 12-digit prefix a valid ID.
     *
     * The check digit is computed here, independently of the validator, so the tests do not trust the code under test.
     * Public because a private static helper is flagged by Rector (make it non-static) and a private
     * instance helper is flagged by Phan (make it static).
     *
     * @return int The check digit (0-9).
     *
     * @throws InvalidArgumentException When the prefix is not exactly 12 digits.
     *
     * @psalm-pure
     */
    public static function checkDigitFor(string $prefix): int
    {
        // Ensure prefix is exactly 12 digits
        if (strlen($prefix) !== 12) {
            throw new InvalidArgumentException(message: 'Prefix must be exactly 12 digits');
        }

        $sum = 0;
        $double = true;

        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) $prefix[$i];

            if ($double) {
                $digit *= 2;
                if ($digit >= 10) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        return (10 - ($sum % 10)) % 10;
    }
}
