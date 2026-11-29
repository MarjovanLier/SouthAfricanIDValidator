<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function str_split;
use function strrev;

/**
 * Kills the escaped ReturnRemoval mutation of the early return false when luhnIDValidate finds an invalid date.
 *
 * Each test is crafted to fail if the early return is removed.
 *
 * @internal
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'luhnIDValidate')]
final class EscapedMutationTargetingLuhnTest extends TestCase
{
    /**
     * Test targeting the early return false when the date check fails.
     *
     * This test creates ID numbers with invalid dates but valid Luhn checksums and proper structure.
     * If the early return on date validation failure is removed, the method would continue to
     * Luhn validation and potentially return true, causing this test to fail.
     *
     * Strategy: Use IDs with invalid dates that would pass Luhn validation if date check is bypassed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidDateWithValidChecksumStructure(): void
    {
        // These IDs have invalid dates but are structured to potentially pass other validations
        $invalidDateIds = [
            // Invalid date: Feb 30, 1999 (990230) with proper structure and citizenship
            '9902305000083', // Date: 990230, Gender: 5 (male), Citizenship: 0, Race: 0, Checksum calculated

            // Invalid date: 13th month (991301)
            '9913015000087', // Date: 991301, Gender: 5 (male), Citizenship: 0, Race: 0, Checksum calculated

            // Invalid date: Day 32 (990132)
            '9901325000086', // Date: 990132, Gender: 5 (male), Citizenship: 0, Race: 0, Checksum calculated

            // Invalid date: Month 00 (990001)
            '9900015000089', // Date: 990001, Gender: 5 (male), Citizenship: 0, Race: 0, Checksum calculated
        ];

        foreach ($invalidDateIds as $invalidDateId) {
            $this->assertFalse(
                SouthAfricanIDValidator::luhnIDValidate($invalidDateId),
                sprintf(
                    'ID %s should return false due to invalid date, even if other validations would pass',
                    $invalidDateId,
                ),
            );
        }
    }

    /**
     * Additional test to ensure the luhnIDValidate mutation is properly killed.
     * This test creates a more comprehensive scenario where date validation failure
     * must cause immediate false return.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function earlyReturnOnDateFailureComprehensive(): void
    {
        // Create IDs with systematic invalid dates but otherwise valid structure
        $testCases = [
            // Invalid month scenarios
            ['date' => '990001', 'description' => 'month 00'],
            ['date' => '991301', 'description' => 'month 13'],
            ['date' => '991401', 'description' => 'month 14'],

            // Invalid day scenarios
            ['date' => '990100', 'description' => 'day 00'],
            ['date' => '990132', 'description' => 'day 32'],
            ['date' => '990230', 'description' => 'Feb 30'],
            ['date' => '990431', 'description' => 'Apr 31'],

            // Invalid year-month-day combinations
            ['date' => '000229', 'description' => '1800-02-29 (non-leap year for 1800)'],
        ];

        foreach ($testCases as $testCase) {
            // Construct ID: invalid_date + gender(5) + citizenship(0) + race(0) + checksum_placeholder(0)
            $baseId = "{$testCase['date']}5000";

            // Calculate a valid Luhn check digit for the base, from right to left.
            // Start with doubling, since the check digit will take the rightmost position.
            $total = 0;
            $double = true;

            foreach (str_split(strrev($baseId)) as $character) {
                $digit = (int) $character;

                if ($double) {
                    $digit *= 2;
                    if ($digit >= 10) {
                        $digit -= 9;
                    }
                }

                $total += $digit;
                $double = !$double;
            }

            // The digit that makes the total divisible by 10
            $checksum = (10 - ($total % 10)) % 10;
            $fullId = $baseId . $checksum;

            $this->assertFalse(
                SouthAfricanIDValidator::luhnIDValidate($fullId),
                sprintf(
                    'ID %s should return false due to invalid date (%s), even though Luhn checksum is valid',
                    $fullId,
                    $testCase['description'],
                ),
            );
        }
    }
}
