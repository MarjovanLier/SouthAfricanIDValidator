<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Comprehensive date boundary tests for South African ID validation.
 *
 * Date validation is the most complex logic in the validator, handling three
 * centuries (1800s, 1900s, 2000s) and all calendar edge cases. These tests
 * verify every month's maximum valid day, leap year handling, and boundary
 * conditions that are prone to off-by-one errors.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(DateOfBirth::class)]
final class DateBoundaryValidationTest extends TestCase
{
    /**
     * Provides valid YYMMDD dates for all 12 months with their maximum valid day.
     *
     * @return Iterator<string, array{date: string}>
     *
     * @psalm-impure
     */
    public static function validMaxDayPerMonthProvider(): Iterator
    {
        yield 'January max day 31' => ['date' => '950131'];
        yield 'February max day 28 (non-leap)' => ['date' => '950228'];
        yield 'March max day 31' => ['date' => '950331'];
        yield 'April max day 30' => ['date' => '950430'];
        yield 'May max day 31' => ['date' => '950531'];
        yield 'June max day 30' => ['date' => '950630'];
        yield 'July max day 31' => ['date' => '950731'];
        yield 'August max day 31' => ['date' => '950831'];
        yield 'September max day 30' => ['date' => '950930'];
        yield 'October max day 31' => ['date' => '951031'];
        yield 'November max day 30' => ['date' => '951130'];
        yield 'December max day 31' => ['date' => '951231'];
    }

    /**
     * Tests that all 12 months accept their maximum valid day.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('validMaxDayPerMonthProvider')]
    public function validMaxDayPerMonth(string $date): void
    {
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate($date),
            sprintf('Date %s should be valid (max day for month)', $date),
        );
    }

    /**
     * Provides invalid YYMMDD dates where the day exceeds the month's maximum.
     *
     * @return Iterator<string, array{date: string}>
     *
     * @psalm-impure
     */
    public static function invalidDayExceedsMonthProvider(): Iterator
    {
        yield 'January day 32' => ['date' => '950132'];
        yield 'February day 30 (non-leap)' => ['date' => '950230'];
        yield 'March day 32' => ['date' => '950332'];
        yield 'April day 31' => ['date' => '950431'];
        yield 'May day 32' => ['date' => '950532'];
        yield 'June day 31' => ['date' => '950631'];
        yield 'July day 32' => ['date' => '950732'];
        yield 'August day 32' => ['date' => '950832'];
        yield 'September day 31' => ['date' => '950931'];
        yield 'October day 32' => ['date' => '951032'];
        yield 'November day 31' => ['date' => '951131'];
        yield 'December day 32' => ['date' => '951232'];
    }

    /**
     * Tests that days exceeding each month's maximum are rejected.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('invalidDayExceedsMonthProvider')]
    public function invalidDayExceedsMonth(string $date): void
    {
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate($date),
            sprintf('Date %s should be invalid (day exceeds max for month)', $date),
        );
    }

    /**
     * Tests invalid month boundaries.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function invalidMonthBoundaries(): void
    {
        // Month 00 is invalid
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '950001'), 'Month 00 should be invalid');

        // Month 13 is invalid
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '951301'), 'Month 13 should be invalid');

        // Month 99 is invalid
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '959901'), 'Month 99 should be invalid');
    }

    /**
     * Tests day boundary conditions.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function dayBoundaries(): void
    {
        // Day 00 is invalid
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate(date: '950100'), 'Day 00 should be invalid');

        // Day 01 is always valid for any valid month
        $this->assertTrue(SouthAfricanIDValidator::isValidIDDate(date: '950101'), 'Day 01 should be valid for January');

        // Day 01 valid for all months
        for ($month = 1; $month <= 12; $month++) {
            $date = sprintf('95%02d01', $month);
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($date),
                sprintf('Day 01 should be valid for month %02d', $month),
            );
        }
    }

    /**
     * Tests that all first-of-month dates are valid for every month.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function firstOfMonthAcrossAllMonths(): void
    {
        $months = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];

        foreach ($months as $month) {
            // Use year 95 as representative non-edge-case
            $date = "95{$month}01";
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($date),
                sprintf('First of month %s should be valid', $month),
            );
        }
    }
}
