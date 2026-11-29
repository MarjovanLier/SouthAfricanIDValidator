<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Dedicated tests to kill specific mutations that are escaping.
 * These tests are designed to fail if early returns are removed, proving they are necessary.
 * The sanitiser early-return test lives in MutationKillerTestsSanitiseTest.
 */
final class MutationKillerTestsEarlyReturnTest extends TestCase
{
    /**
     * Test to kill Line 138 mutation - length validation early return in isValidIDDate().
     *
     * Since we removed length checks from private methods, invalid lengths would now
     * cause different behaviour if this early return is bypassed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line138LengthValidationMutationKiller(): void
    {
        // Test various invalid lengths that should fail at the public method level
        $invalidLengths = [
            '', // 0 chars
            '1', // 1 char
            '12', // 2 chars
            '123', // 3 chars
            '1234', // 4 chars
            '12345', // 5 chars
            '1234567', // 7 chars
            '12345678', // 8 chars
            '123456789', // 9 chars
        ];

        foreach ($invalidLengths as $invalidLength) {
            // These must all return false due to length check
            // If Line 138 mutation is present, some of these might incorrectly pass
            // because they'd get processed by private methods that no longer validate length
            $result = SouthAfricanIDValidator::isValidIDDate($invalidLength);
            $this->assertFalse($result, sprintf(
                "Length {strlen(%s)} input '%s' must fail length validation",
                $invalidLength,
                $invalidLength,
            ));
        }

        // Edge case: Test input that would become valid when prefixed in private methods
        // '010101' -> invalid length 6 check should catch this before private methods process it
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '01010'),
            // 5 chars
            'Length 5 input should fail before being processed as a potential date',
        );
    }

    /**
     * Test to kill Line 143 mutation - early return true for 1800s dates.
     *
     * The key insight: Find dates that are valid as 1800s/1900s but would
     * cause different behaviour (likely failures) if processed as 2000s dates.
     * This ensures the early return at Line 143 is necessary.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line143EarlyReturnEighteenHundredsKiller(): void
    {
        // Strategy: Use dates that would be valid for 1800s/1900s interpretation
        // but invalid or problematic for 2000s interpretation

        // Critical case: Leap years that behave differently across centuries
        // 1900 was NOT a leap year, but 2000 WAS a leap year
        // So 000229 would be:
        // - Invalid as 1900-02-29 (1900 not leap year)
        // - Valid as 2000-02-29 (2000 is leap year)

        // But we need the opposite: valid for 1800s, invalid/different for 2000s

        // Test dates that are clearly valid for 1800s/1900s
        // but would be far future dates in 2000s (potentially handled differently)
        $historicalDates = [
            '880101', // 1888-01-01 vs 2088-01-01 (far future)
            '960229', // 1896-02-29 (valid leap) vs 2096-02-29 (far future leap)
            '990101', // 1999-01-01 vs 2099-01-01 (far future)
        ];

        foreach ($historicalDates as $historicalDate) {
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($historicalDate),
                sprintf('Date %s must be valid via 1800s early return path', $historicalDate),
            );
        }

        // Additional critical test: dates at century boundaries
        // These should definitely use 1800s interpretation and early return
        $centuryBoundaryDates = ['991231', '000101']; // 1999-12-31, 1900-01-01

        foreach ($centuryBoundaryDates as $centuryBoundaryDate) {
            $result = SouthAfricanIDValidator::isValidIDDate($centuryBoundaryDate);
            // At least one should be true to prove the early return is working
            if ($centuryBoundaryDate === '991231') {
                $this->assertTrue($result, 'Date 991231 (1999-12-31) should be valid via 1800s path early return');
            }
        }

        // Stress test: if early return is removed, these dates would
        // all fall through to 2000s validation, potentially causing issues
        $stressTestDates = ['850315', '920229', '970630', '991225'];

        foreach ($stressTestDates as $stressTestDate) {
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($stressTestDate),
                sprintf('Stress test: Date %s must pass via 1800s early return', $stressTestDate),
            );
        }
    }

    /**
     * Integration test to verify the overall flow with mutations in mind.
     * This test would fail if any of the early returns are removed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function integrationMutationResistance(): void
    {
        // Test complete ID validation flow with various inputs
        // Each of these depends on specific early returns working correctly

        // Length validation dependency (Line 138)
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '12345'),
            'Length validation must work correctly',
        );

        // 1800s early return dependency (Line 143)
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '880101'),
            '1800s early return optimization must work correctly',
        );

        // Test the sanitiser in context of full ID validation
        // This indirectly tests the Line 168 mutation
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8701105800085'),
            'Full ID validation should work with sanitiser optimisation',
        );
    }
}
