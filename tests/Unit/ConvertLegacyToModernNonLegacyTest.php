<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that convertLegacyToModern returns modern IDs unchanged and rejects invalid input with null.
 */
final class ConvertLegacyToModernNonLegacyTest extends TestCase
{
    /**
     * Tests that invalid modern indicator returns null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidModernIndicatorReturnsNull(): void
    {
        $legacyId = '8001015009004'; // Valid ID with race indicator 0

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 7);
        $this->assertNull($result, 'Invalid modern indicator 7 should return null');

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 10);
        $this->assertNull($result, 'Invalid modern indicator 10 should return null');

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 0);
        $this->assertNull($result, 'Invalid modern indicator 0 should return null');

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: -8);
        $this->assertNull($result, 'Invalid modern indicator -8 should return null');
    }

    /**
     * Tests that modern IDs with race indicator 8 are returned unchanged.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function modernIdWithIndicatorEightUnchanged(): void
    {
        $modernId = '8001015009087'; // Valid ID already has race indicator 8
        $result = SouthAfricanIDValidator::convertLegacyToModern($modernId);

        $this->assertSame($modernId, $result, 'Modern ID with race indicator 8 should remain unchanged');
    }

    /**
     * Tests that modern IDs with race indicator 9 are returned unchanged.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function modernIdWithIndicatorNineUnchanged(): void
    {
        $modernId = '8001015009095'; // Valid ID has race indicator 9
        $result = SouthAfricanIDValidator::convertLegacyToModern($modernId);

        $this->assertSame($modernId, $result, 'Modern ID with race indicator 9 should remain unchanged');
    }

    /**
     * Tests that invalid IDs return null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidIdReturnsNull(): void
    {
        $invalidId = '1234567890123'; // Invalid ID
        $result = SouthAfricanIDValidator::convertLegacyToModern($invalidId);

        $this->assertNull($result, 'Invalid ID should return null');
    }

    /**
     * Tests that IDs with invalid length return null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidLengthReturnsNull(): void
    {
        $shortId = '800101500908'; // Too short
        $result = SouthAfricanIDValidator::convertLegacyToModern($shortId);

        $this->assertNull($result, 'ID with invalid length should return null');
    }

    /**
     * Tests that IDs with invalid citizenship digit return null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidCitizenshipReturnsNull(): void
    {
        $invalidCitizenshipId = '8001015009307'; // Citizenship digit 3 is invalid
        $result = SouthAfricanIDValidator::convertLegacyToModern($invalidCitizenshipId);

        $this->assertNull($result, 'ID with invalid citizenship digit should return null');
    }
}
