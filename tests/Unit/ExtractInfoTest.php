<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function substr;

/**
 * Unit tests for the extractInfo method in SouthAfricanIDValidator.
 */
final class ExtractInfoTest extends TestCase
{
    /**
     * Tests extractInfo with a valid modern male South African citizen ID.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithValidModernMaleId(): void
    {
        $idNumber = '8001015009087'; // Valid ID: male, citizen, modern format

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertTrue($idValidationResult->offsetGet('valid'), 'ID should be valid');
        $dateComponents = $idValidationResult->offsetGet('date_components');
        $this->assertIsArray($dateComponents, 'Date components should be an array');
        $this->assertSame('80', $dateComponents['year'], 'Year should be 80');
        $this->assertSame('01', $dateComponents['month'], 'Month should be 01');
        $this->assertSame('01', $dateComponents['day'], 'Day should be 01');
        $this->assertSame('male', $idValidationResult->offsetGet('gender'), 'Gender should be male');
        $this->assertSame(
            'south_african_citizen',
            $idValidationResult->offsetGet('citizenship'),
            'Should be SA citizen',
        );
        $this->assertFalse($idValidationResult->offsetGet('is_legacy'), 'Should not be legacy format');
        $this->assertSame(
            'unspecified',
            $idValidationResult->offsetGet('race_indicator'),
            'Race indicator should be unspecified (modern format)',
        );
    }

    /**
     * Tests extractInfo with a valid legacy female permanent resident ID.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithValidLegacyFemaleId(): void
    {
        // Generate a valid legacy ID with female sequence, permanent resident
        $baseId = '800101499910'; // Female (4999), permanent resident (1), legacy (0)
        $sum = 0;
        $double = true;
        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) substr($baseId, offset: $i, length: 1);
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

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertTrue($idValidationResult->offsetGet('valid'), 'ID should be valid');
        $this->assertSame('female', $idValidationResult->offsetGet('gender'), 'Gender should be female');
        $this->assertSame(
            'permanent_resident',
            $idValidationResult->offsetGet('citizenship'),
            'Should be permanent resident',
        );
        $this->assertTrue($idValidationResult->offsetGet('is_legacy'), 'Should be legacy format');
        $this->assertSame(
            'white',
            $idValidationResult->offsetGet('race_indicator'),
            'Race indicator should be white (legacy apartheid classification)',
        );
    }

    /**
     * Tests extractInfo with an invalid ID number.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithInvalidId(): void
    {
        $idNumber = '1234567890123'; // Invalid ID

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertFalse($idValidationResult->offsetGet('valid'), 'ID should be invalid');
        $this->assertNull($idValidationResult->offsetGet('date_components'), 'Date components should be null');
        $this->assertNull($idValidationResult->offsetGet('gender'), 'Gender should be null');
        $this->assertNull($idValidationResult->offsetGet('citizenship'), 'Citizenship should be null');
        $this->assertFalse($idValidationResult->offsetGet('is_legacy'), 'Should not be legacy format');
        $this->assertNull($idValidationResult->offsetGet('race_indicator'), 'Race indicator should be null');
    }

    /**
     * Tests extractInfo with a refugee ID.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithRefugeeId(): void
    {
        $idNumber = '8001015009285'; // Valid 13-digit ID: Male (5009), refugee (2), modern (8)

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertTrue($idValidationResult->offsetGet('valid'), 'ID should be valid');
        $this->assertSame('refugee', $idValidationResult->offsetGet('citizenship'), 'Should be refugee');
        $this->assertSame('male', $idValidationResult->offsetGet('gender'), 'Gender should be male');
    }

    /**
     * Tests extractInfo with ID containing non-numeric characters.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithNonNumericCharacters(): void
    {
        $idNumber = '80-01-01 5009-087'; // Valid ID with formatting

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertTrue($idValidationResult->offsetGet('valid'), 'ID should be valid after sanitisation');
        $dateComponents = $idValidationResult->offsetGet('date_components');
        $this->assertIsArray($dateComponents, 'Date components should be an array');
        // The typed property is nullable, so this null check is not already implied by assertIsArray().
        $components = $idValidationResult->dateComponents?->toArray();
        $this->assertNotNull($components, 'Date components should not be null');
        $this->assertArrayHasKey('year', $components, 'Date components should have year');
        $this->assertSame('80', $dateComponents['year'], 'Year should be extracted correctly');

        $this->assertSame('male', $idValidationResult->offsetGet('gender'), 'Gender should be extracted correctly');
    }

    /**
     * Tests extractInfo with too short ID.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoWithTooShortId(): void
    {
        $idNumber = '80010150090'; // Too short

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertFalse($idValidationResult->offsetGet('valid'), 'ID should be invalid');
        $this->assertNull($idValidationResult->offsetGet('date_components'), 'Date components should be null');
        $this->assertNull($idValidationResult->offsetGet('gender'), 'Gender should be null');
    }
}
