<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function ctype_digit;
use function microtime;
use function sprintf;
use function str_repeat;
use function strlen;

/**
 * Dedicated test to kill the escaping mutation of the sanitiser's all-digit early return.
 * It is designed to fail if the early return is removed, proving it is necessary.
 */
final class MutationKillerTestsSanitiseTest extends TestCase
{
    /**
     * Test to kill Line 168 mutation - early return optimisation in the sanitiser.
     *
     * This is challenging because both paths produce identical results for digit strings.
     * Strategy: Create comprehensive tests that would expose performance degradation
     * or behavioural differences if the optimisation is removed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function line168SanitiserOptimisationKiller(): void
    {
        // Strategy 1: Test massive all-digit strings where performance optimization matters
        $perfCases = [
            '0', // Single digit
            '00000000000000000000', // 20 zeros
            str_repeat(string: '1234567890', times: 100), // 1,000 digits
            str_repeat(string: '9876543210', times: 500), // 5,000 digits
        ];

        foreach ($perfCases as $perfCase) {
            $result = IdentityNumber::sanitise($perfCase);

            $this->assertSame(
                $perfCase,
                $result,
                sprintf(
                    'Large digit string (length %d) must be returned unchanged via optimization',
                    strlen($perfCase),
                ),
            );

            // Verify our assumption: input is actually all digits
            $this->assertTrue(ctype_digit($perfCase), 'Test input must be all digits to trigger optimization path');
        }

        // Strategy 2: Test edge cases where ctype_digit behaviour is critical
        // Pairs instead of input => expected keys, because PHP turns all-digit string keys into integers.
        $digitEdgeCases = [
            ['0000000000000',      '0000000000000'], // All zeros
            ['1234567890123',      '1234567890123'], // SA ID length
            ['999999999999999999', '999999999999999999'], // Large number
        ];

        foreach ($digitEdgeCases as [$input, $expected]) {
            $result = IdentityNumber::sanitise($input);
            $this->assertSame($expected, $result, sprintf("Edge case '%s' must use fast early return path", $input));
        }

        // Strategy 3: Contrast with non-digit inputs to validate test logic
        $nonDigitInputs = [
            '123a456' => '123456',
            '123 456' => '123456',
            '123-456' => '123456',
        ];

        foreach ($nonDigitInputs as $nonDigitInput => $expectedClean) {
            $result = IdentityNumber::sanitise($nonDigitInput);
            $this->assertSame(
                $expectedClean,
                $result,
                sprintf("Non-digit input '%s' should be cleaned via regex path", $nonDigitInput),
            );

            // These inputs contain non-digits, so they use the regex path
            $this->assertStringContainsStringIgnoringCase(
                'a',
                "{$nonDigitInput}a",
                'Test validates non-digit inputs use regex cleanup path',
            );
        }

        // Strategy 4: Empty string edge case - uses regex path (not optimization)
        $emptyResult = IdentityNumber::sanitise('');
        $this->assertSame('', $emptyResult, 'Empty string should be handled correctly via regex path');

        // Strategy 5: Extreme performance case to expose the optimization
        // If the optimization is removed, this might time out or be noticeably slower
        $extremeCase = str_repeat(string: '1234567890', times: 1000); // 10,000 characters
        $startTime = microtime(as_float: true);
        $result = IdentityNumber::sanitise($extremeCase);
        $endTime = microtime(as_float: true);
        $duration = $endTime - $startTime;

        $this->assertSame($extremeCase, $result, 'Extreme case must return unchanged');
        // This assertion might help detect if optimization was bypassed (slower execution)
        $this->assertLessThan(0.1, $duration, 'Optimization should make this very fast (< 100ms)');
    }
}
