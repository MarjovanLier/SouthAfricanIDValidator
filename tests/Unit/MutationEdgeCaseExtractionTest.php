<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Edge case tests that kill mutation escapes in the extraction and duplicate detection methods.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
final class MutationEdgeCaseExtractionTest extends TestCase
{
    /**
     * Test that gender comparison requires integer cast.
     * String "4999" > "5000" lexicographically but int 4999 < 5000.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function genderNeedsIntegerComparison(): void
    {
        // This is the critical test - string vs int comparison gives opposite results!

        // Female with sequence 4999 (just under boundary)
        $femaleId = '8001014999089';
        $gender = SouthAfricanIDValidator::extractGender($femaleId);
        $this->assertSame('female', $gender, 'Int 4999 < 5000 so female');

        // Male with sequence 5000 (exactly at boundary)
        $maleId = '8001015000083';
        $gender2 = SouthAfricanIDValidator::extractGender($maleId);
        $this->assertSame('male', $gender2, 'Int 5000 >= 5000 so male');

        // Critical: "0999" as string > "5000" but as int 999 < 5000
        $femaleIdWithZero = '8001010999084'; // Sequence "0999"
        $gender3 = SouthAfricanIDValidator::extractGender($femaleIdWithZero);
        $this->assertSame('female', $gender3, 'String "0999" > "5000" but int 999 < 5000');
    }

    /**
     * Test extractInfo with edge cases for validation states.
     * Must distinguish between false, null, and true from luhnIDValidate.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function extractInfoValidationStates(): void
    {
        // Valid ID - luhnIDValidate returns true
        $validId = '8001015009087';
        $idValidationResult = SouthAfricanIDValidator::extractInfo($validId);
        $this->assertTrue($idValidationResult->offsetGet('valid'), 'Valid ID has valid=true');
        $this->assertIsArray($idValidationResult->offsetGet('date_components'), 'Has date components');

        // Invalid checksum - luhnIDValidate returns false
        $invalidChecksum = '8001015009088';
        $info2 = SouthAfricanIDValidator::extractInfo($invalidChecksum);
        $this->assertFalse($info2->offsetGet('valid'), 'Invalid checksum has valid=false');
        $this->assertNull($info2->offsetGet('date_components'), 'No date components');

        // Invalid citizenship - luhnIDValidate returns null
        $invalidCitizen = '8001015009387';
        $info3 = SouthAfricanIDValidator::extractInfo($invalidCitizen);
        $this->assertFalse($info3->offsetGet('valid'), 'Invalid citizenship has valid=false');
        $this->assertNull($info3->offsetGet('date_components'), 'No date components');

        // Too short - does not pass length check
        $tooShort = '800101500908';
        $info4 = SouthAfricanIDValidator::extractInfo($tooShort);
        $this->assertFalse($info4->offsetGet('valid'), 'Too short has valid=false');
    }

    /**
     * Test wouldBeDuplicates with strict comparison.
     * The substr comparison uses === for type safety.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function duplicatesStrictComparison(): void
    {
        // Test with identical first 11 digits
        $validId = '8001015009087';
        $sameFirstElevenId = '8001015009095'; // Same first 11, different checksum
        $this->assertTrue(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $sameFirstElevenId),
            'Same first 11 digits are duplicates',
        );

        // Test with different first 11 digits
        $differentDayId = '8001025009084'; // Different day
        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $differentDayId),
            'Different first 11 digits are not duplicates',
        );

        // Test with invalid lengths
        $shortId = '800101500908'; // 12 chars
        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($validId, $shortId),
            'Short ID cannot be duplicate',
        );
        $this->assertFalse(
            SouthAfricanIDValidator::wouldBeDuplicates($shortId, $validId),
            'Short ID cannot be duplicate (reversed)',
        );
    }

    /**
     * Test extraction methods with non-13 character input.
     * All should handle incorrect lengths properly.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function extractionMethodsLengthValidation(): void
    {
        $tooShort = '800101500908'; // 12 chars
        $tooLong = '80010150090877'; // 14 chars

        // extractDateComponents
        $this->assertNull(
            SouthAfricanIDValidator::extractDateComponents($tooShort),
            'extractDateComponents rejects 12 chars',
        );
        $this->assertNull(
            SouthAfricanIDValidator::extractDateComponents($tooLong),
            'extractDateComponents rejects 14 chars',
        );

        // extractGender
        $this->assertNull(SouthAfricanIDValidator::extractGender($tooShort), 'extractGender rejects 12 chars');
        $this->assertNull(SouthAfricanIDValidator::extractGender($tooLong), 'extractGender rejects 14 chars');

        // extractCitizenship
        $this->assertNull(
            SouthAfricanIDValidator::extractCitizenship($tooShort),
            'extractCitizenship rejects 12 chars',
        );
        $this->assertNull(SouthAfricanIDValidator::extractCitizenship($tooLong), 'extractCitizenship rejects 14 chars');

        // isLegacyID
        $this->assertFalse(SouthAfricanIDValidator::isLegacyID($tooShort), 'isLegacyID rejects 12 chars');
        $this->assertFalse(SouthAfricanIDValidator::isLegacyID($tooLong), 'isLegacyID rejects 14 chars');
    }
}
