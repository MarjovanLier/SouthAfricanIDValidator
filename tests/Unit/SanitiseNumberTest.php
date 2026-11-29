<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function sprintf;

/**
 * Tests that sanitising keeps the digits of an input and drops every other byte.
 */
#[CoversMethod(IdentityNumber::class, 'sanitise')]
final class SanitiseNumberTest extends TestCase
{
    /**
     * Tests that hyphens and letters are removed and a clean number stays unchanged.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function sanitiseNumber(): void
    {
        $this->assertSame(
            '123456',
            IdentityNumber::sanitise('123-456'),
            "Must remove hyphens from '123-456' and return '123456'",
        );
        $this->assertSame(
            '123',
            IdentityNumber::sanitise('abc123'),
            "Must remove letters from 'abc123' and return only digits '123'",
        );

        // Test for already clean number (all digits)
        $this->assertSame(
            '123456',
            IdentityNumber::sanitise('123456'),
            "Already clean number '123456' must remain unchanged",
        );
    }

    /**
     * Tests sanitisation of invisible Unicode characters.
     *
     * Verifies that invisible characters like zero-width joiners, RTL/LTR marks,
     * and other Unicode formatting characters are properly removed.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function sanitiseInvisibleUnicodeCharacters(): void
    {
        // Test with various invisible Unicode characters that can be copy-pasted
        $testCases = [
            // Zero-width characters
            "8701\u{200B}105\u{200C}800\u{200D}085" => '8701105800085', // Zero-width space, ZWNJ, ZWJ
            // RTL/LTR marks
            "8701\u{202A}105\u{202B}800085" => '8701105800085', // Left-to-right embedding, right-to-left embedding
            // Combining characters
            "870110\u{0301}5800085" => '8701105800085', // Combining acute accent
            // All noise (no digits)
            "\u{200B}\u{200C}\u{200D}" => '', // Only invisible characters
        ];

        foreach ($testCases as $input => $expected) {
            $this->assertSame(
                $expected,
                IdentityNumber::sanitise($input),
                // Hex shows the invisible bytes that the raw input would hide in the failure message.
                sprintf('Failed to sanitise input with bytes 0x%s', bin2hex($input)),
            );
        }
    }

    /**
     * Tests sanitisation with all non-digit input.
     *
     * Ensures that input containing only noise returns empty string, not null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function sanitiseNumberAllNoise(): void
    {
        $allNoiseInputs = [
            '!!!',
            'ABCDEF',
            '---***',
            '   ',
            '',
        ];

        foreach ($allNoiseInputs as $allNoiseInput) {
            $this->assertSame(
                '',
                IdentityNumber::sanitise($allNoiseInput),
                sprintf('All-noise input "%s" should return empty string', $allNoiseInput),
            );
        }
    }
}
