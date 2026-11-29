<?php

/**
 * Copyright (c) 2024 MarjovanLier
 *
 * This source code is licensed under the MIT license.
 *
 * See the LICENSE file for more information.
 */

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function str_repeat;

/**
 * Tests for edge cases to improve code coverage.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(IdentityNumber::class)]
final class EdgeCaseCoverageTest extends TestCase
{
    /**
     * Tests that sanitising keeps only the digits for unusual inputs.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function sanitiseNumberWithEdgeCases(): void
    {
        // Test normal cases
        $result = IdentityNumber::sanitise('123abc456');
        $this->assertSame('123456', $result, 'Expected non-digits to be removed');

        // Test empty string
        $result = IdentityNumber::sanitise('');
        $this->assertSame('', $result, 'Expected empty string to remain empty');

        // Test string with no digits
        $result = IdentityNumber::sanitise('abcdef');
        $this->assertSame('', $result, 'Expected string with no digits to return empty string');

        // Test string that is already all digits (optimization path)
        $result = IdentityNumber::sanitise('1234567890');
        $this->assertSame('1234567890', $result, 'Expected all-digit string to be returned unchanged');

        // Test with special characters
        $result = IdentityNumber::sanitise('!@#$%^&*()123');
        $this->assertSame('123', $result, 'Expected special characters to be removed');

        // Test with unicode characters
        $result = IdentityNumber::sanitise('123αβγ456');
        $this->assertSame('123456', $result, 'Expected unicode characters to be removed');

        // Test with null bytes (edge case for the byte filter)
        $result = IdentityNumber::sanitise("123\0456");
        $this->assertSame('1236', $result, 'Expected non-digit characters to be removed including null byte effects');

        // Test with very long string
        $longString = str_repeat(string: 'a1b2c3', times: 1000);
        $result = IdentityNumber::sanitise($longString);
        $expected = str_repeat(string: '123', times: 1000);
        $this->assertSame($expected, $result, 'Expected long string to be processed correctly');
    }

    /**
     * Tests uncovered branches in the validator.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function uncoveredValidatorPaths(): void
    {
        // Test with various invalid formats that might trigger different paths
        $testCases = [
            // String that becomes empty after sanitisation
            'abcdefghijklm',
            // String with only special characters
            '!@#$%^&*()_+-=',
            // Mixed valid and invalid characters resulting in wrong length
            'a1b2c3d4e5f6g',
            // Unicode characters
            'αβγδεζηθικλμ',
            // Whitespace
            '             ',
            // Tabs and newlines
            "\t\n\r\t\n\r\t\n\r\t\n\r",
        ];

        foreach ($testCases as $testCase) {
            $result = SouthAfricanIDValidator::luhnIDValidate($testCase);
            $this->assertFalse($result, sprintf('Expected validation to fail for input: %s', $testCase));
        }
    }
}
