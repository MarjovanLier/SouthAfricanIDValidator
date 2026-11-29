<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Edge case tests that kill mutation escapes in the legacy to modern ID conversion.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
final class MutationEdgeCaseConversionTest extends TestCase
{
    /**
     * Test convertLegacyToModern with validation edge cases.
     * The validation must return exactly true, not truthy.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function convertLegacyValidationStrictness(): void
    {
        // Test with invalid checksum - luhnIDValidate returns false
        $invalidChecksum = '8001015009000'; // Wrong checksum
        $result = SouthAfricanIDValidator::convertLegacyToModern($invalidChecksum);
        $this->assertNull($result, 'Invalid checksum returns null');

        // Test with invalid citizenship - luhnIDValidate returns null
        $invalidCitizen = '8001015009304'; // Citizenship 3 is invalid
        $result2 = SouthAfricanIDValidator::convertLegacyToModern($invalidCitizen);
        $this->assertNull($result2, 'Invalid citizenship returns null');

        // Test with non-legacy (modern) ID - should return unchanged
        $modernId = '8001015009087'; // Race indicator 8 (modern)
        $result3 = SouthAfricanIDValidator::convertLegacyToModern($modernId);
        $this->assertSame($modernId, $result3, 'Modern ID returns unchanged');

        // Test with valid legacy - should convert
        $legacyId = '8001015009004'; // Race indicator 0 (legacy)
        $result4 = SouthAfricanIDValidator::convertLegacyToModern($legacyId);
        $this->assertIsString($result4, 'Valid legacy converts');
        $this->assertSame('8001015009087', $result4, 'Conversion is correct');
    }

    /**
     * Test bit shift operation in convertLegacyToModern.
     * The << operator and > 9 check are critical.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function convertLegacyBitShiftLogic(): void
    {
        // Test conversion that exercises the bit shift path
        $legacyId = '8001015009004'; // Valid legacy with race 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);
        $this->assertIsString($result, 'Conversion succeeds');

        // Verify the checksum was recalculated correctly
        $isValid = SouthAfricanIDValidator::luhnIDValidate($result);
        $this->assertTrue($isValid, 'Converted ID has valid checksum');

        // Test with different race indicators to ensure algorithm works
        $legacyIds = [
            '8001015009012' => '1', // Race 1
            '8001015009020' => '2', // Race 2
            '8001015009038' => '3', // Race 3
        ];

        foreach ($legacyIds as $legacy => $race) {
            $converted = SouthAfricanIDValidator::convertLegacyToModern((string) $legacy);
            if ($converted !== null) {
                $this->assertTrue(
                    SouthAfricanIDValidator::luhnIDValidate($converted),
                    sprintf('Converted ID from race %s is valid', $race),
                );
            }
        }
    }

    /**
     * Test string casting in convertLegacyToModern.
     * The integer modernIndicator must be cast to string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function convertLegacyStringCasting(): void
    {
        $legacyId = '8001015009004'; // Valid legacy

        // Test with integer 8 (default)
        $result8 = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 8);
        $this->assertIsString($result8, 'Returns string');
        $this->assertSame('8001015009087', $result8, 'Casts 8 to string correctly');

        // Test with integer 9
        $result9 = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 9);
        $this->assertIsString($result9, 'Returns string');
        $this->assertSame('8001015009095', $result9, 'Casts 9 to string correctly');
    }
}
