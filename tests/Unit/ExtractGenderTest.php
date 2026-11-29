<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Unit tests for the extractGender method in SouthAfricanIDValidator.
 */
final class ExtractGenderTest extends TestCase
{
    /**
     * Tests extractGender with various female sequence numbers.
     *
     * @param string $sequenceNumber The 4-digit sequence number.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[DataProvider('femaleSequenceProvider')]
    public function extractGenderWithFemaleSequences(string $sequenceNumber): void
    {
        $baseId = "800101{$sequenceNumber}08";
        $sum = 0;
        $double = true;
        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) $baseId[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        $checksum = (10 - ($sum % 10)) % 10;
        $idNumber = $baseId . $checksum;

        $result = SouthAfricanIDValidator::extractGender($idNumber);

        $this->assertSame('female', $result, sprintf('Sequence %s should indicate female', $sequenceNumber));
    }

    /**
     * Tests extractGender with various male sequence numbers.
     *
     * @param string $sequenceNumber The 4-digit sequence number.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[DataProvider('maleSequenceProvider')]
    public function extractGenderWithMaleSequences(string $sequenceNumber): void
    {
        $baseId = "800101{$sequenceNumber}08";
        $sum = 0;
        $double = true;
        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) $baseId[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        $checksum = (10 - ($sum % 10)) % 10;
        $idNumber = $baseId . $checksum;

        $result = SouthAfricanIDValidator::extractGender($idNumber);

        $this->assertSame('male', $result, sprintf('Sequence %s should indicate male', $sequenceNumber));
    }

    /**
     * Provides female sequence numbers for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function femaleSequenceProvider(): Iterator
    {
        yield ['0000'];
        // Minimum female
        yield ['0001'];
        yield ['1234'];
        yield ['2500'];
        // Middle
        yield ['4998'];
        yield ['4999'];
    }

    /**
     * Provides male sequence numbers for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function maleSequenceProvider(): Iterator
    {
        yield ['5000'];
        // Minimum male
        yield ['5001'];
        yield ['6789'];
        yield ['7500'];
        // Middle
        yield ['9998'];
        yield ['9999'];
    }

    /**
     * Tests extractGender with invalid ID length.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractGenderWithInvalidLength(): void
    {
        $idNumber = '123456789'; // Too short

        $result = SouthAfricanIDValidator::extractGender($idNumber);

        $this->assertNull($result, 'Should return null for invalid length');
    }

    /**
     * Tests extractGender with non-numeric characters.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractGenderWithNonNumericCharacters(): void
    {
        $idNumber = '80-01-01 5009-087'; // Valid male ID with formatting

        $result = SouthAfricanIDValidator::extractGender($idNumber);

        $this->assertSame('male', $result, 'Should extract gender after sanitisation');
    }

    /**
     * Tests extractGender at the boundary (4999/5000).
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractGenderAtBoundary(): void
    {
        // Test 4999 (female)
        $femaleId = '8001014999087';
        $result = SouthAfricanIDValidator::extractGender($femaleId);
        $this->assertSame('female', $result, '4999 should be female');

        // Test 5000 (male)
        $maleId = '8001015000087';
        $result = SouthAfricanIDValidator::extractGender($maleId);
        $this->assertSame('male', $result, '5000 should be male');
    }

    /**
     * Tests that extractGender reads only the sequence number and does not validate the ID.
     *
     * Records current behaviour: an invalid citizenship digit or checksum still gives a gender.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractGenderDoesNotValidate(): void
    {
        $this->assertSame('male', SouthAfricanIDValidator::extractGender('8001015009387'), 'Citizenship digit 3');
        $this->assertSame('female', SouthAfricanIDValidator::extractGender('8001014999000'), 'Bad checksum');
    }

    /**
     * Tests that a fullwidth digit is not read as a digit, so the input is too short.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractGenderWithFullwidthDigit(): void
    {
        $this->assertNull(SouthAfricanIDValidator::extractGender("\u{FF18}001015009087"));
    }
}
