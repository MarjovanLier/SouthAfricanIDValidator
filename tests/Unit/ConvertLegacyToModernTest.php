<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

use function str_split;
use function strlen;
use function strrev;

/**
 * Unit tests for the convertLegacyToModern method in SouthAfricanIDValidator.
 *
 * Tests the conversion of legacy South African ID numbers (with race indicators 0-7)
 * to modern format (with race indicator 8) including checksum recalculation.
 */
final class ConvertLegacyToModernTest extends TestCase
{
    /**
     * Tests conversion of a legacy ID with race indicator 0 (White).
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function convertLegacyWhiteIndicator(): void
    {
        $legacyId = '8001015009004'; // Valid ID with race indicator 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertIsString(
            $result,
            'convertLegacyToModern should return a string for valid legacy ID with race indicator 0',
        );
        $this->assertStringStartsWith('80010150090', $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('8', $result[11], 'Race indicator should be changed to 8 by default');
        $this->assertSame(13, strlen($result), 'Result should be exactly 13 digits');
        $this->assertSame('8001015009087', $result, 'The complete converted ID should match expected');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The converted ID should pass Luhn validation',
        );
    }

    /**
     * Tests conversion of a legacy ID with race indicator 1 (Cape Coloured).
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function convertLegacyCapeColouredIndicator(): void
    {
        $legacyId = '8001015009012'; // Valid ID with race indicator 1
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertIsString(
            $result,
            'convertLegacyToModern should return a string for valid legacy ID with race indicator 1',
        );
        $this->assertStringStartsWith('80010150090', $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('8', $result[11], 'Race indicator should be changed to 8 by default');
        $this->assertSame('8001015009087', $result, 'The complete converted ID should match expected');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The converted ID should pass Luhn validation',
        );
    }

    /**
     * Tests conversion with explicit modern indicator 9.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function convertLegacyWithIndicator9(): void
    {
        $legacyId = '8001015009004'; // Valid ID with race indicator 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 9);

        $this->assertIsString($result, 'convertLegacyToModern should return a string when using indicator 9');
        $this->assertStringStartsWith('80010150090', $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('9', $result[11], 'Race indicator should be changed to 9 when specified');
        $this->assertSame('8001015009095', $result, 'The complete converted ID with indicator 9 should match expected');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The converted ID with indicator 9 should pass Luhn validation',
        );
    }

    /**
     * Tests conversion with female sequence numbers (0000-4999).
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function convertFemaleSequenceNumber(): void
    {
        // Generate a valid female ID with race indicator 1
        $baseId = '800101499901';
        $checksum = self::calculateLuhnChecksum($baseId);
        $femaleId = $baseId . $checksum;
        $result = SouthAfricanIDValidator::convertLegacyToModern($femaleId);

        $this->assertIsString($result, 'convertLegacyToModern should return a string for valid female ID');
        $this->assertStringStartsWith('80010149990', $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('8', $result[11], 'Race indicator should be changed to 8');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The converted female ID should pass Luhn validation',
        );
    }

    /**
     * Tests conversion with male sequence numbers (5000-9999).
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function convertMaleSequenceNumber(): void
    {
        // Generate a valid male ID with race indicator 0
        $baseId = '800101500000';
        $checksum = self::calculateLuhnChecksum($baseId);
        $maleId = $baseId . $checksum;
        $result = SouthAfricanIDValidator::convertLegacyToModern($maleId);

        $this->assertIsString($result, 'convertLegacyToModern should return a string for valid male ID');
        $this->assertStringStartsWith('80010150000', $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('8', $result[11], 'Race indicator should be changed to 8');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The converted male ID should pass Luhn validation',
        );
    }

    /**
     * Tests checksum recalculation accuracy.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function checksumRecalculationAccuracy(): void
    {
        // Test with a known legacy ID and expected modern result
        $legacyId = '8001015009004'; // Valid legacy ID with race indicator 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertIsString($result, 'Result should be a string');

        // Manually verify the checksum calculation
        $expectedBase = '800101500908';
        $this->assertStringStartsWith($expectedBase, $result, 'Base ID should match expected');

        // The checksum should be recalculated correctly
        // Note: The recalculated checksum might differ from original due to different race indicator
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            'The recalculated ID should pass Luhn validation',
        );
        $this->assertSame('8001015009087', $result, 'The complete ID should match expected result');
    }

    /**
     * Tests that formatted input whose 12th character is not a digit comes back unchanged.
     *
     * The method reads the race indicator from the raw input, not from the digits, so a space there is not a
     * legacy indicator.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function separatorAtRacePositionIsUnchanged(): void
    {
        $this->assertSame('800101 5009 004', SouthAfricanIDValidator::convertLegacyToModern('800101 5009 004'));
    }

    /**
     * Tests that a separator inside the first 11 characters is copied into the result.
     *
     * Records current behaviour: the method takes the first 11 raw characters and counts the hyphen as 0 in the
     * check digit, so the result does not pass Luhn validation.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function separatorInFirstElevenIsKept(): void
    {
        $result = SouthAfricanIDValidator::convertLegacyToModern('8001-015009004');

        $this->assertSame('8001-01500982', $result);
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($result));
    }

    /**
     * Helper method to calculate Luhn checksum for testing.
     *
     * Computed here, independently of the validator, so the tests do not trust the code under test.
     * Public because a private static helper is flagged by Rector (make it non-static) and a private
     * instance helper is flagged by Phan (make it static).
     *
     * @param string $number The 12-digit number to calculate checksum for.
     *
     * @return int The calculated checksum digit.
     *
     * @psalm-pure
     */
    public static function calculateLuhnChecksum(string $number): int
    {
        $sum = 0;
        $double = true; // Start with doubling for 12th digit from right

        // Process from right to left
        foreach (str_split(strrev($number)) as $character) {
            $digit = (int) $character;

            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        return (10 - ($sum % 10)) % 10;
    }
}
