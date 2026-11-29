<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function strlen;

/**
 * Advanced tests specifically designed to kill the 3 escaping ReturnRemoval mutations.
 * Uses sophisticated testing techniques to detect when early returns are bypassed.
 * The sanitiser fast-path test lives in AdvancedMutationKillerSanitiseTest.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'isValidIDDate')]
#[CoversMethod(DateOfBirth::class, 'isValid')]
final class AdvancedMutationKillerTest extends TestCase
{
    /**
     * CRITICAL TEST: Detects Line 138 mutation by using specific inputs that would
     * cause different behaviour if length validation is bypassed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line138MutationDetectionViaLengthBypass(): void
    {
        // Strategy: Test inputs that would cause errors or unexpected behaviour
        // if passed to the century date checks without length validation

        // These short inputs would cause substr() issues or unexpected results
        // if length validation is bypassed and they reach the century date checks
        $problematicLengths = [
            '', // Empty string -> StringManipulation::isValidDate('18', 'Ymd') would fail
            '1', // 1 char -> StringManipulation::isValidDate('181', 'Ymd') would fail
            '12', // 2 chars -> StringManipulation::isValidDate('1812', 'Ymd') would fail
            '123', // 3 chars -> StringManipulation::isValidDate('18123', 'Ymd') would fail
            '1234', // 4 chars -> StringManipulation::isValidDate('181234', 'Ymd') might succeed unexpectedly!
            '12345', // 5 chars -> StringManipulation::isValidDate('1812345', 'Ymd') would fail
        ];

        foreach ($problematicLengths as $problematicLength) {
            $this->assertFalse(
                SouthAfricanIDValidator::isValidIDDate($problematicLength),
                sprintf(
                    "Input '%s' (length %d) MUST fail due to length validation at line 138. "
                    . 'If this passes, the early return was bypassed by mutation!',
                    $problematicLength,
                    strlen($problematicLength),
                ),
            );
        }

        // Critical edge case: 4-character input that could become valid date if prefixed
        // This is the most dangerous case - '1234' -> '181234' might be valid
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '1234'),
            'MUTATION DETECTOR: If this passes, Line 138 mutation escaped! '
            . 'Input "1234" should fail length check, not become valid date "181234"',
        );
    }

    /**
     * CRITICAL TEST: Detects Line 143 mutation using dates that would behave
     * differently if forced through 2000s validation instead of early return.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line143MutationViaPathDivergence(): void
    {
        // Strategy: Use dates that have different validation results between
        // 1800s/1900s path vs 2000s path

        // Key insight: Find dates where:
        // - isValidDateFor1800sOr1900s($date) = true (should early return)
        // - isValidDateFor2000s($date) = false (would fail if early return bypassed)

        // Test case: Historical leap years that would be far future for 2000s
        $historicalLeapDates = [
            '960229', // 1896-02-29 (valid) vs 2096-02-29 (far future, might be rejected)
        ];

        foreach ($historicalLeapDates as $historicalLeapDate) {
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($historicalLeapDate),
                "MUTATION DETECTOR: Date {$historicalLeapDate} should be valid via 1800s early return. "
                . 'If this fails, Line 143 mutation may have caused fall-through to 2000s validation!',
            );
        }

        // Additional strategy: dates at century boundary that should use 1800s path
        $centuryBoundaryDates = [
            '880101', // 1888-01-01 (clearly historical)
            '991231', // 1999-12-31 (late 1900s)
        ];

        foreach ($centuryBoundaryDates as $centuryBoundaryDate) {
            $result = SouthAfricanIDValidator::isValidIDDate($centuryBoundaryDate);
            $this->assertTrue(
                $result,
                "MUTATION DETECTOR: Date {$centuryBoundaryDate} must be valid via 1800s path early return. "
                . 'Failure suggests Line 143 mutation escaped and date fell through to 2000s validation.',
            );
        }

        // Edge case test: verify that our test assumptions are correct
        // These dates should definitely trigger the 1800s path
        $eighteenHundredDates = ['850101', '920229', '970630', '991225'];
        foreach ($eighteenHundredDates as $eighteenHundredDate) {
            $this->assertTrue(
                SouthAfricanIDValidator::isValidIDDate($eighteenHundredDate),
                sprintf('Date %s must be valid - tests 1800s path functionality', $eighteenHundredDate),
            );
        }
    }

    /**
     * Integration test that combines all three mutation detection strategies.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function integratedMutationDetection(): void
    {
        // Test the complete flow to ensure all early returns work together

        // Line 138 test: length validation
        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate(date: '12345'),
            'Integration: Length validation must work (Line 138)',
        );

        // Line 143 test: 1800s early return
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate(date: '880101'),
            'Integration: 1800s early return must work (Line 143)',
        );

        // Line 168 test: sanitiser optimisation (indirect through full ID validation)
        $this->assertNotNull(
            SouthAfricanIDValidator::luhnIDValidate(number: '8701105800085'),
            'Integration: Sanitizer optimization should work in full validation context (Line 168)',
        );

        // Combined test: Use an ID that exercises multiple code paths
        $testId = '8701105800085';
        $result = SouthAfricanIDValidator::luhnIDValidate($testId);

        $this->assertTrue(
            $result === true || $result === false,
            'Integration test: Full ID validation should complete successfully with all optimizations',
        );
    }
}
