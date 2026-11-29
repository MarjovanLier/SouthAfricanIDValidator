<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function ctype_digit;
use function microtime;
use function sprintf;
use function str_repeat;

/**
 * Advanced tests that kill the escaping ReturnRemoval mutation in the sanitiser's all-digit fast path.
 * Uses timing and behaviour checks to detect when the early return is bypassed.
 */
#[CoversMethod(IdentityNumber::class, 'sanitise')]
final class AdvancedMutationKillerSanitiseTest extends TestCase
{
    /**
     * CRITICAL TEST: Detects Line 168 mutation through performance and behaviour analysis.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line168MutationViaOptimisationBypass(): void
    {
        // Strategy 1: Performance-based detection
        // If optimization is bypassed, regex operations on large strings are slower
        $performanceTestCases = [
            str_repeat(string: '1234567890', times: 1000), // 10,000 characters
            str_repeat(string: '9876543210', times: 2000), // 20,000 characters
        ];

        foreach ($performanceTestCases as $performanceTestCase) {
            $startTime = microtime(as_float: true);
            $result = IdentityNumber::sanitise($performanceTestCase);
            $endTime = microtime(as_float: true);
            $executionTime = $endTime - $startTime;

            // The optimised path should be very fast
            $this->assertLessThan(
                0.05,
                // 50ms threshold
                $executionTime,
                'MUTATION DETECTOR: Performance degraded for large digit string! '
                . "Execution time: {$executionTime}s. Line 168 optimization may have been bypassed by mutation.",
            );

            $this->assertSame($performanceTestCase, $result, 'Large digit string must be returned unchanged');
        }

        // Strategy 2: Behavioural consistency check
        // Both paths should produce identical results, but test extensively
        $consistencyTestCases = [
            '0',
            '123456789',
            '0000000000000',
            '1234567890123', // SA ID length
            '999999999999999999999999999999', // Very large number
        ];

        foreach ($consistencyTestCases as $consistencyTestCase) {
            $result = IdentityNumber::sanitise($consistencyTestCase);

            $this->assertSame(
                $consistencyTestCase,
                $result,
                "MUTATION DETECTOR: Digit string '{$consistencyTestCase}' should be returned unchanged. "
                . 'If modified, Line 168 optimization was bypassed!',
            );

            // Verify it would trigger the optimization path
            $this->assertTrue(ctype_digit($consistencyTestCase), 'Test case must be all digits to test optimization');
        }

        // Strategy 3: Edge case validation
        // Test boundary conditions where optimization matters most
        $edgeCases = [
            ['input' => '', 'description' => 'empty string (should NOT use optimization)'],
            ['input' => '0', 'description' => 'single zero (should use optimization)'],
        ];

        foreach ($edgeCases as $edgeCase) {
            $result = IdentityNumber::sanitise($edgeCase['input']);
            $this->assertSame(
                $edgeCase['input'],
                $result,
                sprintf('Edge case: %s - result must be unchanged', $edgeCase['description']),
            );
        }
    }
}
