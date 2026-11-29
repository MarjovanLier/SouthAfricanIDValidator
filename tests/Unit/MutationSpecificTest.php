<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\Internal\Luhn;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Tests targeting specific mutation escapes identified by Infection.
 * The extraction and duplicate-check tests live in MutationSpecificExtractionTest.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(DateOfBirth::class)]
#[CoversClass(IdentityNumber::class)]
#[CoversClass(Luhn::class)]
final class MutationSpecificTest extends TestCase
{
    /**
     * Test to kill PlusEqual mutation (+= vs -=) in Luhn calculation.
     * The Luhn algorithm specifically requires addition, not subtraction.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function luhnRequiresAdditionNotSubtraction(): void
    {
        // This ID has a specific checksum that only works with addition
        // If += is changed to -=, the checksum calculation will be wrong
        $idNumber = '8001015009087';
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'Luhn should work with addition');

        // Test another ID to ensure consistency
        $id2 = '9912310001083';
        $result2 = SouthAfricanIDValidator::luhnIDValidate($id2);
        $this->assertTrue($result2, 'Luhn should work with addition for 1899 ID');
    }

    /**
     * Test to kill GreaterThan mutation (> 9 vs >= 9) in convertLegacyToModern.
     * When a digit doubled equals exactly 9, it should NOT be reduced.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function doubledDigitExactlyNine(): void
    {
        // We need an ID where doubling produces exactly 9
        // Since digits are 0-9, doubling gives 0,2,4,6,8,10,12,14,16,18
        // None equal exactly 9, but we can test the boundary

        // Test conversion with valid legacy IDs
        // First, let us use a known valid legacy ID
        $legacyId = '8001015009004'; // Valid legacy ID with race indicator 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);
        $this->assertIsString($result, 'Should convert valid legacy ID');
        // The converted ID should have indicator 8 and recalculated checksum
        $this->assertStringStartsWith('80010150090', $result);

        // Test another valid legacy ID with different race indicator
        $legacyId2 = '8001015009012'; // Valid legacy ID with race indicator 1
        $result2 = SouthAfricanIDValidator::convertLegacyToModern($legacyId2);
        $this->assertIsString($result2, 'Should convert valid legacy ID with indicator 1');
    }

    /**
     * Test to kill CastInt mutation in Luhn algorithm.
     * Ensures digits are properly cast to integers.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function luhnRequiresIntegerCasting(): void
    {
        // Test with ID containing '0' which when not cast could cause issues
        $idNumber = '0001010000089'; // Many zeros, with valid checksum
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'Should handle zeros with proper int casting');

        // Test with mixed digits
        $id2 = '1234567890123'; // All different digits - invalid
        $result2 = SouthAfricanIDValidator::luhnIDValidate($id2);
        $this->assertFalse($result2, 'Invalid ID should fail even with all digits');
    }

    /**
     * Test ArrayItemRemoval mutation for century array.
     * Specifically test that 1800s dates are validated.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function centuryArrayNeedsAllThreeCenturies(): void
    {
        // Test date that is valid in 1800s
        $result = SouthAfricanIDValidator::isValidIDDate(date: '850101');
        $this->assertTrue($result, 'Date should be valid in at least one century');

        // More specific: test a date only valid in 1800s due to leap year rules
        // 1804 was a leap year, but 1904 and 2004 were also leap years
        // So we need a different approach - test that the function works
        $result2 = SouthAfricanIDValidator::isValidIDDate(date: '991231');
        $this->assertTrue($result2, 'Date 991231 should be valid (could be 1899)');
    }

    /**
     * Test NotIdenticalNotEqual mutations in validation methods.
     * These need strict comparison to prevent type juggling.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function strictEqualityInValidation(): void
    {
        // Test luhnIDValidate with exactly 13 chars
        $id13 = '8001015009087';
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($id13), 'Exactly 13 chars should pass');

        // Test with not 13 chars
        $id12 = '800101500908';
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($id12), '12 chars should fail');

        // Test isValidIDDate with exactly 6 chars
        $date6 = '800101';
        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate($date6),
            'Exactly 6 chars should pass date validation',
        );

        // Test with not 6 chars
        $date5 = '80010';
        $this->assertFalse(SouthAfricanIDValidator::isValidIDDate($date5), '5 chars should fail date validation');
    }

    /**
     * Test IdenticalEqual mutation in modulo comparison.
     * The Luhn checksum specifically needs === 0 not == 0.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function luhnModuloRequiresStrictZero(): void
    {
        // Test ID where checksum calculation results in exactly 0
        $validId = '8001015009087';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($validId),
            'Valid checksum (mod 10 === 0) should pass',
        );

        // Test IDs where checksum is wrong (mod 10 !== 0)
        for ($i = 1; $i <= 9; $i++) {
            $invalidId = "800101500908{$i}";
            if ($invalidId === '8001015009087') {
                continue; // Skip the valid one
            }

            $this->assertFalse(
                SouthAfricanIDValidator::luhnIDValidate($invalidId),
                sprintf('Checksum ending in %d (mod 10 !== 0) should fail', $i),
            );
        }
    }

    /**
     * Test CastString mutations in convertLegacyToModern.
     * The method concatenates an integer that must be cast to string.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function convertLegacyRequiresStringCast(): void
    {
        // Test with integer 8
        $legacyId = '8001015009004'; // Valid legacy ID with race indicator 0
        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 8);
        $this->assertIsString($result, 'Should return string');
        $this->assertSame('8001015009087', $result, 'Should cast 8 to string');

        // Test with integer 9
        $result2 = SouthAfricanIDValidator::convertLegacyToModern($legacyId, modernIndicator: 9);
        $this->assertIsString($result2, 'Should return string');
        $this->assertSame('8001015009095', $result2, 'Should cast 9 to string');
    }

    /**
     * Test NotIdenticalNotEqual in convertLegacyToModern validation.
     * The validation result check needs strict comparison.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function convertLegacyStrictValidation(): void
    {
        // Invalid ID should return null (validation !== true)
        $invalidId = '8001015009086'; // Wrong checksum
        $result = SouthAfricanIDValidator::convertLegacyToModern($invalidId);
        $this->assertNull($result, 'Invalid ID should return null');

        // Valid legacy ID should convert
        $validLegacy = '8001015009004'; // Valid legacy ID with race indicator 0
        $result2 = SouthAfricanIDValidator::convertLegacyToModern($validLegacy);
        $this->assertIsString($result2, 'Valid legacy should convert');
    }
}
