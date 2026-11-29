<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Tests targeting mutation escapes in the extraction and duplicate-check methods, as identified by Infection.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(IdentityNumber::class)]
final class MutationSpecificExtractionTest extends TestCase
{
    /**
     * Test to kill CastInt mutation in extractGender.
     * The sequence number must be cast to int for comparison.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function genderExtractionRequiresIntCast(): void
    {
        // Test boundary case where string comparison would differ from int
        $femaleId = '8001010499088'; // Sequence "0499" vs 499 (female, < 5000)
        $gender = SouthAfricanIDValidator::extractGender($femaleId);
        $this->assertSame('female', $gender, 'Sequence 0499 as int is < 5000');

        // Test with leading zeros in male range
        $maleId = '8001015001082'; // Sequence "5001" vs 5001 (male, >= 5000)
        $gender2 = SouthAfricanIDValidator::extractGender($maleId);
        $this->assertSame('male', $gender2, 'Sequence 5001 as int is >= 5000');
    }

    /**
     * Test NotIdenticalNotEqual mutations in extractInfo.
     * The validation checks need strict comparison.
     *
     * offsetGet is called directly, because mago does not see exceptions thrown through array syntax.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoStrictValidation(): void
    {
        // Test with fully valid ID
        $validId = '8001015009087';
        $idValidationResult = SouthAfricanIDValidator::extractInfo($validId);
        $this->assertTrue($idValidationResult->offsetGet('valid'), 'Valid ID should have valid=true');

        // Test with invalid checksum (luhnIDValidate returns false)
        $invalidChecksum = '8001015009086';
        $info2 = SouthAfricanIDValidator::extractInfo($invalidChecksum);
        $this->assertFalse($info2->offsetGet('valid'), 'Invalid checksum should have valid=false');

        // Test with invalid citizenship (luhnIDValidate returns null)
        $invalidCitizen = '8001015009387'; // Citizenship 3
        $info3 = SouthAfricanIDValidator::extractInfo($invalidCitizen);
        $this->assertFalse($info3->offsetGet('valid'), 'Invalid citizenship should have valid=false');
    }

    /**
     * Test all length checks in extraction methods.
     * These mutations change !== 13 to != 13.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractionMethodsLengthChecks(): void
    {
        // Test extractDateComponents
        $short = '123456789012'; // 12 chars
        $this->assertNull(
            SouthAfricanIDValidator::extractDateComponents($short),
            'extractDateComponents should return null for non-13 char input',
        );

        // Test extractGender
        $this->assertNull(
            SouthAfricanIDValidator::extractGender($short),
            'extractGender should return null for non-13 char input',
        );

        // Test extractCitizenship
        $this->assertNull(
            SouthAfricanIDValidator::extractCitizenship($short),
            'extractCitizenship should return null for non-13 char input',
        );

        // Test isLegacyID
        $this->assertFalse(
            SouthAfricanIDValidator::isLegacyID($short),
            'isLegacyID should return false for non-13 char input',
        );
    }

    /**
     * Test wouldBeDuplicates length checks and string comparison.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function wouldBeDuplicatesStrictChecks(): void
    {
        // Test both IDs must be 13 chars
        $validId = '8001015009087';
        $shortId = '800101500908'; // 12 chars

        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($shortId, $validId),
            'Should return false when first ID is not 13 chars',
        );

        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $shortId),
            'Should return false when second ID is not 13 chars',
        );

        // Test string comparison (=== vs ==)
        $id2 = '8001015009095'; // Same first 11 digits
        $this->assertTrue(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $id2),
            'Should return true for same first 11 digits',
        );

        $id3 = '8001025009084'; // Different first 11 digits
        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $id3),
            'Should return false for different first 11 digits',
        );
    }
}
