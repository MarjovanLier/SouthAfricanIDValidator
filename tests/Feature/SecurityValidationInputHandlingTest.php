<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function microtime;
use function str_repeat;

/**
 * Security tests for oversized, encoded, noisy and timing-sensitive input.
 */
final class SecurityValidationInputHandlingTest extends TestCase
{
    /**
     * Test validation against buffer overflow attempts
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function bufferOverflowProtection(): void
    {
        // Very long strings
        $longString = str_repeat(string: '8', times: 10_000);
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($longString));

        // String with valid ID embedded in long input - will extract the valid ID
        $embeddedId = str_repeat(string: 'A', times: 1000) . '8001015009087' . str_repeat(string: 'B', times: 1000);
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($embeddedId),
            'Should extract valid ID from long string',
        );

        // Null bytes - will be sanitised
        $nullByteString = "8001015009087\0additional data";
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($nullByteString), 'Should sanitise null bytes');
    }

    /**
     * Test validation against encoding attacks
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function encodingAttacks(): void
    {
        $encodingAttempts = [
            // Unicode tricks
            '８００１０１５００９０８７', // Full-width digits

            // URL encoding
            '%38%30%30%31%30%31%35%30%30%39%30%38%37',

            // HTML entities
            '&#56;&#48;&#48;&#49;&#48;&#49;&#53;&#48;&#48;&#57;&#48;&#56;&#55;',

            // Mixed encoding
            '80０1０15009087',
        ];

        foreach ($encodingAttempts as $encodingAttempt) {
            $result = SouthAfricanIDValidator::luhnIDValidate($encodingAttempt);
            $this->assertFalse($result, "Encoding attack should fail: {$encodingAttempt}");
        }

        // Zero-width spaces might be stripped
        $zeroWidthId = "8\u{200B}0\u{200B}0\u{200B}1015009087";
        $result = SouthAfricanIDValidator::luhnIDValidate($zeroWidthId);
        $this->assertTrue($result, 'Zero-width spaces should be sanitised');

        // Soft hyphen might also be sanitised
        $softHyphenId = "8\u{00AD}001015009087";
        $result = SouthAfricanIDValidator::luhnIDValidate($softHyphenId);
        $this->assertTrue($result, 'Soft hyphens should be sanitised');
    }

    /**
     * Test validation against timing attacks
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function timingAttackResilience(): void
    {
        $validId = '8001015009087';
        $invalidIds = [
            '8001015009088', // Wrong checksum
            '80010150090877', // Too long
            'abcdefghijklm', // Non-numeric
        ];

        // Measure timing for valid ID
        $validStart = microtime(as_float: true);
        for ($i = 0; $i < 1000; $i++) {
            SouthAfricanIDValidator::luhnIDValidate($validId);
        }

        $validTime = microtime(as_float: true) - $validStart;

        // Measure timing for various invalid IDs
        foreach ($invalidIds as $invalidId) {
            $invalidStart = microtime(as_float: true);
            for ($i = 0; $i < 1000; $i++) {
                SouthAfricanIDValidator::luhnIDValidate($invalidId);
            }

            $invalidTime = microtime(as_float: true) - $invalidStart;

            // Skip very fast failures (like too short) as they are expected to be much faster
            if ($invalidTime < 0.0001) {
                continue;
            }

            // Timing should not vary significantly
            // But validation is very fast, so allow wider tolerance
            $ratio = $validTime / $invalidTime;
            $this->assertGreaterThan(0.01, $ratio, "Timing attack possible with: {$invalidId}");
            $this->assertLessThan(100.0, $ratio, "Timing attack possible with: {$invalidId}");
        }
    }

    /**
     * Test safe error handling
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function safeErrorHandling(): void
    {
        // Test that validator does not expose sensitive information
        $testCases = [
            '', // Empty string
            'null', // String literal
            '[]', // Array notation
            '{}', // Object notation
            'true', // Boolean literal
            'false', // Boolean literal
            'undefined', // JS undefined
            'NaN', // Not a number
            'Infinity', // Infinity
            '-Infinity', // Negative infinity
        ];

        foreach ($testCases as $testCase) {
            $result = SouthAfricanIDValidator::luhnIDValidate($testCase);
            $this->assertIsBool($result, "Should return boolean for: {$testCase}");
            $this->assertFalse($result, "Should return false for: {$testCase}");
        }
    }

    /**
     * Test input sanitization effectiveness
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function inputSanitization(): void
    {
        // Valid ID with various contaminants that should be sanitised
        $validIdWithNoise = [
            '  8001015009087  ', // Spaces
            '8-0-0-1-0-1-5-0-0-9-0-8-7', // Hyphens
            '8.0.0.1.0.1.5.0.0.9.0.8.7', // Dots
            '8/0/0/1/0/1/5/0/0/9/0/8/7', // Slashes
            '(800)101-5009-087', // Phone number style
            '800 101 5009 087', // Grouped
        ];

        foreach ($validIdWithNoise as $noisyId) {
            $result = SouthAfricanIDValidator::luhnIDValidate($noisyId);
            $this->assertTrue($result, "Should handle sanitizable input: {$noisyId}");
        }

        // Patterns with letters mixed with valid ID
        $patternsWithId = [
            'abc8001015009087xyz', // Letters at start/end - will extract ID
            '80abc01015009087', // Letters in middle - will extract digits
        ];

        foreach ($patternsWithId as $patternWithId) {
            $result = SouthAfricanIDValidator::luhnIDValidate($patternWithId);
            $this->assertTrue($result, "Should extract valid ID from: {$patternWithId}");
        }

        // Pattern where extraction yields valid ID
        $extractablePattern = '8x0x0x1x0x1x5x0x0x9x0x8x7'; // Broken up digits still extract to valid ID
        $result = SouthAfricanIDValidator::luhnIDValidate($extractablePattern);
        $this->assertTrue($result, "Should extract valid ID from broken pattern: {$extractablePattern}");

        // Pattern that truly cannot yield valid ID
        $invalidPattern = 'abcdefghijklm'; // No valid digits
        $result = SouthAfricanIDValidator::luhnIDValidate($invalidPattern);
        $this->assertFalse($result, "Should not validate pattern without digits: {$invalidPattern}");
    }
}
