<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function substr;

/**
 * Comprehensive edge case testing for South African ID validation
 * Tests the gender, citizenship, race, length, formatting and checksum edge cases discovered through analysis
 */
final class ComprehensiveEdgeCaseStructureTest extends TestCase
{
    /**
     * Test gender code boundaries
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function genderBoundaries(): void
    {
        // Female range: 0000-4999
        $prefix = '900101000000'; // Min female
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with minimum female gender code (0000) must be recognised as valid',
        );
        $prefix = '900101499900'; // Max female
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with maximum female gender code (4999) must be recognised as valid',
        );

        // Male range: 5000-9999
        $prefix = '900101500000'; // Min male
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with minimum male gender code (5000) must be recognised as valid',
        );
        $prefix = '900101999900'; // Max male
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with maximum male gender code (9999) must be recognised as valid',
        );
    }

    /**
     * Test all valid citizenship values
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function citizenshipValues(): void
    {
        // Valid values: 0, 1, 2
        $prefix = '900101500000'; // Citizen (0)
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with citizenship digit 0 (South African citizen) must be recognised as valid',
        );
        $prefix = '900101500010'; // Permanent resident (1)
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with citizenship digit 1 (permanent resident) must be recognised as valid',
        );
        $prefix = '900101500020'; // Refugee (2)
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with citizenship digit 2 (refugee) must be recognised as valid',
        );

        // Invalid values: 3-9
        $prefix = '900101500030'; // Invalid (3)
        $this->assertNull(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with invalid citizenship digit 3 must return null to indicate constraint violation',
        );
        $prefix = '900101500040'; // Invalid (4)
        $this->assertNull(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with invalid citizenship digit 4 must return null to indicate constraint violation',
        );
    }

    /**
     * Test all race indicator values (0-9 are all valid)
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function raceIndicatorValues(): void
    {
        // Test all race indicators 0-9
        for ($race = 0; $race <= 9; $race++) {
            $prefix = "90010150000{$race}";
            $idNumber = $prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix);
            $this->assertTrue(
                SouthAfricanIDValidator::luhnIDValidate($idNumber),
                sprintf('Failed for race indicator: %d, ID: %s', $race, $idNumber),
            );
        }
    }

    /**
     * Test input sanitization
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function inputSanitization(): void
    {
        // ID with spaces and hyphens should be sanitised
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '800101-5009 087'),
            'ID with hyphens and spaces must be sanitised and recognised as valid',
        );
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8001015009087'),
            'Same ID without formatting must be recognised as valid',
        );

        // Same ID with different formatting
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '80 01 01 5009 087'),
            'ID with spaces between groups must be sanitised and recognised as valid',
        );
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '80-01-01-5009-087'),
            'ID with hyphens between all groups must be sanitised and recognised as valid',
        );
    }

    /**
     * Test length validation
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function lengthValidation(): void
    {
        // Too short
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: '800101500908'),
            'ID with 12 digits must fail validation as South African IDs require exactly 13 digits',
        );

        // Too long
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: '80010150090877'),
            'ID with 14 digits must fail validation as South African IDs require exactly 13 digits',
        );

        // Correct length
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8001015009087'),
            'ID with exactly 13 digits must be recognised as having the correct length',
        );
    }

    /**
     * Test Luhn checksum edge cases
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function luhnChecksumEdgeCases(): void
    {
        // ID with checksum digit 0
        $prefix = '800101500000';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix)),
            'ID with checksum digit 0 must be recognised as valid when Luhn algorithm produces 0',
        );

        // Test invalid checksums - intentionally use wrong checksums
        $prefix = '800101500908';
        $validId = $prefix . ComprehensiveEdgeCaseTest::checkDigitFor($prefix);
        $lastDigit = (int) substr($validId, offset: -1);
        $wrongChecksum1 = ($lastDigit + 1) % 10;
        $wrongChecksum2 = ($lastDigit + 2) % 10;

        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(substr($validId, offset: 0, length: 12) . $wrongChecksum1),
            sprintf('ID with incorrect checksum digit %d must fail Luhn validation', $wrongChecksum1),
        );
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(substr($validId, offset: 0, length: 12) . $wrongChecksum2),
            sprintf('ID with incorrect checksum digit %d must fail Luhn validation', $wrongChecksum2),
        );
    }
}
