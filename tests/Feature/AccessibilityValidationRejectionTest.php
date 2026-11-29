<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Tests that input from assistive technology without a usable ID number is rejected.
 */
final class AccessibilityValidationRejectionTest extends TestCase
{
    /**
     * Test with voice input patterns
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function voiceInputPatterns(): void
    {
        // Voice input might produce these patterns
        $voicePatterns = [
            'eight zero zero one zero one five zero zero nine zero eight seven',
            'eight double zero one zero one five double zero nine zero eight seven',
            'eight hundred and one zero one five thousand and nine zero eight seven',
        ];

        // These should all fail as they are not numeric
        foreach ($voicePatterns as $voicePattern) {
            $result = SouthAfricanIDValidator::luhnIDValidate($voicePattern);
            $this->assertFalse($result, "Should not validate voice pattern: {$voicePattern}");
        }
    }

    /**
     * Test with Braille display compatibility formats
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function brailleDisplayCompatibility(): void
    {
        // Braille displays might show numbers in specific formats
        $validId = '8001015009087';

        // Standard numeric format should work
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($validId));

        // Braille Unicode patterns should not validate
        $braillePattern = '⠼⠓⠚⠚⠁⠚⠁⠑⠚⠚⠊⠚⠓⠛'; // Braille numbers
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($braillePattern));
    }

    /**
     * Test with high contrast mode considerations
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function highContrastModeInput(): void
    {
        // High contrast mode should not affect validation
        // but users might make more input errors

        $highContrastErrors = [
            '8OO1O15OO9O87', // O instead of 0
            'B00101500908T', // B/8 and T/7 confusion
            'S001015009087', // S/5 confusion
        ];

        foreach ($highContrastErrors as $highContrastError) {
            $result = SouthAfricanIDValidator::luhnIDValidate($highContrastError);
            $this->assertFalse($result, "Should not validate high contrast error: {$highContrastError}");
        }
    }

    /**
     * Test with assistive technology paste buffers
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function assistiveTechPasteBuffers(): void
    {
        // Assistive tech might add metadata to paste buffers
        $pasteBufferFormats = [
            'ID: 8001015009087',
            'South African ID: 8001015009087',
            '[8001015009087]',
            '(8001015009087)',
            'Copy of 8001015009087',
        ];

        // These contain the valid ID and will be sanitised
        foreach ($pasteBufferFormats as $pasteBufferFormat) {
            $result = SouthAfricanIDValidator::luhnIDValidate($pasteBufferFormat);
            $this->assertTrue($result, "Should extract ID from paste buffer format: {$pasteBufferFormat}");
        }

        // Test formats without valid ID
        $invalidFormats = [
            'ID: ',
            'South African ID: none',
            '[invalid]',
            '()',
            'Copy of nothing',
        ];

        foreach ($invalidFormats as $invalidFormat) {
            $result = SouthAfricanIDValidator::luhnIDValidate($invalidFormat);
            $this->assertFalse($result, "Should not validate without valid ID: {$invalidFormat}");
        }
    }

    /**
     * Test error recovery for accessibility
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function accessibleErrorRecovery(): void
    {
        // Common errors that should be clearly invalid
        $accessibilityErrors = [
            '', // Empty
            '123', // Too short
            '80010150090871234567', // Too long
            'ABCDEFGHIJKLM', // Letters
            '800101500908!', // Special character
        ];

        foreach ($accessibilityErrors as $accessibilityError) {
            $result = SouthAfricanIDValidator::luhnIDValidate($accessibilityError);
            $this->assertFalse($result, sprintf("Must clearly reject: '%s'", $accessibilityError));
        }
    }
}
