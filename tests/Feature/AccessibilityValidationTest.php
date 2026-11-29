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
 * Tests for accessibility and internationalization scenarios
 */
final class AccessibilityValidationTest extends TestCase
{
    /**
     * Test validation with screen reader formatted input
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function screenReaderFormattedInput(): void
    {
        // Screen readers might add pauses or formatting
        $screenReaderFormats = [
            '8 0 0 1 0 1 5 0 0 9 0 8 7', // Spaces between each digit
            '800-101-5009-087', // Grouped with hyphens
            '800 101 5009 087', // Grouped with spaces
            '8001015009087', // Normal format
        ];

        foreach ($screenReaderFormats as $screenReaderFormat) {
            $result = SouthAfricanIDValidator::luhnIDValidate($screenReaderFormat);
            $this->assertTrue($result, "Should handle screen reader format: {$screenReaderFormat}");
        }
    }

    /**
     * Test with various keyboard layouts and input methods
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function internationalKeyboardLayouts(): void
    {
        // Test IDs that might be entered on different keyboard layouts
        $keyboardVariants = [
            '8001015009087', // Standard
            '８００１０１５００９０８７', // Japanese full-width
            '8OO1O15OO9O87', // Common OCR/typing confusion (O vs 0)
            '800l0l5009087', // Common confusion (l vs 1)
        ];

        // Only the standard format should validate
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($keyboardVariants[0]));
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($keyboardVariants[1]));
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($keyboardVariants[2]));
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($keyboardVariants[3]));
    }

    /**
     * Test with copy-paste artifacts
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function copyPasteArtifacts(): void
    {
        $copyPasteVariants = [
            "\t8001015009087", // Leading tab
            "8001015009087\n", // Trailing newline
            "\r\n8001015009087\r\n", // Windows line endings
            ' 8001015009087 ', // Leading/trailing spaces
            '​8001015009087​', // Zero-width spaces
            '‎8001015009087‏', // LTR/RTL marks
        ];

        foreach ($copyPasteVariants as $copyPasteVariant) {
            $result = SouthAfricanIDValidator::luhnIDValidate($copyPasteVariant);
            $this->assertTrue($result, 'Should handle copy-paste artifacts');
        }
    }

    /**
     * Test with right-to-left (RTL) language contexts
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function rtlLanguageContext(): void
    {
        // RTL languages might affect string handling
        $rtlFormats = [
            '8001015009087', // LTR
            "\u{202E}8001015009087\u{202C}", // RTL override
            "\u{200F}8001015009087", // RTL mark
        ];

        // Clean numeric string should validate
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($rtlFormats[0]));

        // RTL marks might be sanitised
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($rtlFormats[1]), 'RTL override might be sanitised');
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($rtlFormats[2]), 'RTL mark might be sanitised');
    }

    /**
     * Test with mobile accessibility features
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function mobileAccessibilityFeatures(): void
    {
        // Mobile devices might auto-format numbers
        $mobileFormats = [
            '8001015009087', // Standard
            '800-101-500-9087', // Auto-formatted like phone
            '800.101.500.9087', // Dot separated
            '800 101 500 9 087', // Voice-to-text spacing
        ];

        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($mobileFormats[0]));
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($mobileFormats[1]));
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($mobileFormats[2]));
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($mobileFormats[3]));
    }

    /**
     * Test with cognitive accessibility patterns
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function cognitiveAccessibilityPatterns(): void
    {
        // Users with cognitive disabilities might enter IDs in chunks
        $chunkedEntries = [
            '800101-5009087',
            '8001-01-5009087',
            '80-01-01-50-09-087',
            '8001015009087',
        ];

        foreach ($chunkedEntries as $chunkedEntry) {
            $result = SouthAfricanIDValidator::luhnIDValidate($chunkedEntry);
            $this->assertTrue($result, "Should handle chunked entry: {$chunkedEntry}");
        }
    }

    /**
     * Test with alternative input devices
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function alternativeInputDevices(): void
    {
        // Alternative input devices might produce different patterns
        $alternativeInputs = [
            '8001015009087', // Standard keyboard
            ' 8001015009087', // Switch device (might add spaces)
            '8001015009087 ', // Eye tracking (might add trailing space)
            '8 001015009087', // Head tracking (might have gaps)
        ];

        foreach ($alternativeInputs as $alternativeInput) {
            $result = SouthAfricanIDValidator::luhnIDValidate($alternativeInput);
            $this->assertTrue($result, sprintf("Should handle alternative input: '%s'", $alternativeInput));
        }
    }
}
