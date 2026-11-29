<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\Contract\CitizenshipInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\DateComponentsInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\GenderInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\RaceIndicatorInterface;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function count;
use function sprintf;

/**
 * Verifies that extractInfo() results are consistent with individual extraction methods.
 *
 * A bug in one extraction path could go undetected if only one method is tested.
 * These tests cross-check that all public methods agree on the same ID input.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
final class ConsistencyValidationTest extends TestCase
{
    /**
     * Tests that extractInfo() agrees with individual methods for a modern male SA citizen.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function modernMaleCitizenConsistency(): void
    {
        // Modern male SA citizen: 8701105800085
        // DOB: 87-01-10, sequence 5800 (male), citizenship 0 (SA citizen), race 8 (modern)
        $idNumber = '8701105800085';

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);
        $dateComponents = SouthAfricanIDValidator::extractDateComponents($idNumber);
        $gender = SouthAfricanIDValidator::extractGender($idNumber);
        $citizenship = SouthAfricanIDValidator::extractCitizenship($idNumber);
        $isLegacy = SouthAfricanIDValidator::isLegacyID($idNumber);

        // extractInfo agrees with luhnIDValidate
        $this->assertTrue($idValidationResult->valid, 'extractInfo should mark this ID as valid');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            'luhnIDValidate should agree with extractInfo',
        );

        // Gender consistency
        $resultGender = $idValidationResult->gender;
        $this->assertInstanceOf(GenderInterface::class, $resultGender, 'Valid ID must have gender');
        $this->assertSame($gender, $resultGender->value, 'extractInfo().gender must match extractGender()');
        $this->assertTrue($idValidationResult->isMale(), 'isMale() must be true for male sequence');
        $this->assertFalse($idValidationResult->isFemale(), 'isFemale() must be false for male sequence');

        // Citizenship consistency
        $resultCitizenship = $idValidationResult->citizenship;
        $this->assertInstanceOf(CitizenshipInterface::class, $resultCitizenship, 'Valid ID must have citizenship');
        $this->assertSame(
            $citizenship,
            $resultCitizenship->value,
            'extractInfo().citizenship must match extractCitizenship()',
        );
        $this->assertTrue(
            $idValidationResult->isSouthAfricanCitizen(),
            'isSouthAfricanCitizen() must be true for citizenship digit 0',
        );

        // Date components consistency
        $this->assertNotNull($dateComponents, 'extractDateComponents should return data');
        $resultDate = $idValidationResult->dateComponents;
        $this->assertInstanceOf(
            DateComponentsInterface::class,
            $resultDate,
            'extractInfo should include date components',
        );
        $this->assertSame(
            $dateComponents,
            $resultDate->toArray(),
            'extractInfo().dateComponents must match extractDateComponents()',
        );

        // Legacy status consistency
        $this->assertSame($isLegacy, $idValidationResult->isLegacy, 'extractInfo().isLegacy must match isLegacyID()');
        $this->assertFalse($isLegacy, 'Race indicator 8 is modern, not legacy');
    }

    /**
     * Tests consistency for a legacy female permanent resident.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function legacyFemalePermanentResidentConsistency(): void
    {
        // Legacy female permanent resident: 5001010001108
        // DOB: 50-01-01, seq 0001 (female), cit 1 (perm res), race 0 (legacy White)
        $idNumber = '5001010001108';

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);
        $gender = SouthAfricanIDValidator::extractGender($idNumber);
        $citizenship = SouthAfricanIDValidator::extractCitizenship($idNumber);
        $isLegacy = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertTrue($idValidationResult->valid, 'ID must be valid');
        $resultGender = $idValidationResult->gender;
        $this->assertInstanceOf(GenderInterface::class, $resultGender, 'Valid ID must have gender');
        $this->assertSame($gender, $resultGender->value);
        $this->assertTrue($idValidationResult->isFemale(), 'Sequence < 5000 must be female');
        $resultCitizenship = $idValidationResult->citizenship;
        $this->assertInstanceOf(CitizenshipInterface::class, $resultCitizenship, 'Valid ID must have citizenship');
        $this->assertSame($citizenship, $resultCitizenship->value);
        $this->assertSame('permanent_resident', $citizenship);
        $this->assertFalse($idValidationResult->isSouthAfricanCitizen(), 'Permanent resident is not SA citizen');
        $this->assertSame($isLegacy, $idValidationResult->isLegacy);
        $this->assertTrue($isLegacy, 'Race indicator 0 is legacy');
    }

    /**
     * Tests consistency for a refugee ID.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function refugeeConsistency(): void
    {
        // Refugee male: 8001015002280
        // DOB: 80-01-01, seq 5002 (male), cit 2 (refugee), race 8 (modern)
        $idNumber = '8001015002280';

        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);
        $citizenship = SouthAfricanIDValidator::extractCitizenship($idNumber);

        $this->assertTrue($idValidationResult->valid, 'ID must be valid');
        $resultCitizenship = $idValidationResult->citizenship;
        $this->assertInstanceOf(CitizenshipInterface::class, $resultCitizenship, 'Valid ID must have citizenship');
        $this->assertSame($citizenship, $resultCitizenship->value);
        $this->assertSame('refugee', $citizenship);
        $this->assertFalse($idValidationResult->isSouthAfricanCitizen(), 'Refugee is not SA citizen');
        $this->assertSame(Citizenship::Refugee, $resultCitizenship);
    }

    /**
     * Tests that batchValidate matches individual luhnIDValidate calls.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function batchValidateMatchesIndividual(): void
    {
        $ids = [
            '8701105800085', // Valid
            '1234567890123', // Invalid (bad checksum)
            '0000000000000', // Invalid (invalid date)
            '8001015009087', // Valid
        ];

        $batchResults = SouthAfricanIDValidator::batchValidate($ids);

        // Verify all IDs are present in results
        $this->assertCount(count($ids), $batchResults, 'Batch should return one result per input');

        // Verify each result matches individual validation
        // PHP converts numeric string keys to integers, so cast back to string
        foreach ($batchResults as $idNumber => $batchResult) {
            $idStr = (string) $idNumber;
            $individual = SouthAfricanIDValidator::luhnIDValidate($idStr);
            $this->assertSame(
                $individual,
                $batchResult,
                sprintf('batchValidate result must match luhnIDValidate for ID %s', $idStr),
            );
        }
    }

    /**
     * Tests that wouldBeDuplicates correctly identifies legacy/modern pairs from convertLegacyToModern.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function legacyModernPairsAreDuplicates(): void
    {
        // Valid legacy ID: 5001010001108
        $legacyId = '5001010001108';

        $modernId = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertNotNull($modernId, 'Conversion should succeed for valid legacy ID');
        $this->assertTrue(
            SouthAfricanIDValidator::wouldBeDuplicates($legacyId, $modernId),
            'Legacy and modern versions must share the same first 11 digits',
        );

        // The modern version should also be valid
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($modernId),
            'Converted modern ID must pass validation',
        );
    }

    /**
     * Tests that extractInfo toArray matches individual field access.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function extractInfoToArrayConsistency(): void
    {
        $idNumber = '8701105800085';
        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $this->assertTrue($idValidationResult->valid, 'ID must be valid for this test');
        $resultGender = $idValidationResult->gender;
        $this->assertInstanceOf(GenderInterface::class, $resultGender, 'Valid ID must have gender');
        $resultCitizenship = $idValidationResult->citizenship;
        $this->assertInstanceOf(CitizenshipInterface::class, $resultCitizenship, 'Valid ID must have citizenship');
        $resultRace = $idValidationResult->raceIndicator;
        $this->assertInstanceOf(RaceIndicatorInterface::class, $resultRace, 'Valid ID must have race indicator');
        $resultDate = $idValidationResult->dateComponents;
        $this->assertInstanceOf(DateComponentsInterface::class, $resultDate, 'Valid ID must have date components');

        // Compare the full array at once to avoid PHPStan offset access issues
        $expected = [
            'valid' => $idValidationResult->valid,
            'date_components' => $resultDate->toArray(),
            'gender' => $resultGender->value,
            'citizenship' => $resultCitizenship->value,
            'is_legacy' => $idValidationResult->isLegacy,
            'race_indicator' => $resultRace->value,
        ];

        $this->assertSame($expected, $idValidationResult->toArray(), 'toArray() must match DTO properties');
    }

    /**
     * Tests that ArrayAccess on IDValidationResult matches property access.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     * @throws InvalidArgumentException
     */
    #[Test]
    public function arrayAccessConsistencyWithProperties(): void
    {
        $idNumber = '8701105800085';
        $idValidationResult = SouthAfricanIDValidator::extractInfo($idNumber);

        $resultGender = $idValidationResult->gender;
        $this->assertInstanceOf(GenderInterface::class, $resultGender, 'Valid ID must have gender');
        $resultCitizenship = $idValidationResult->citizenship;
        $this->assertInstanceOf(CitizenshipInterface::class, $resultCitizenship, 'Valid ID must have citizenship');
        $resultRace = $idValidationResult->raceIndicator;
        $this->assertInstanceOf(RaceIndicatorInterface::class, $resultRace, 'Valid ID must have race indicator');

        $this->assertSame($idValidationResult->valid, $idValidationResult->offsetGet('valid'));
        $this->assertSame($resultGender->value, $idValidationResult->offsetGet('gender'));
        $this->assertSame($resultCitizenship->value, $idValidationResult->offsetGet('citizenship'));
        $this->assertSame($idValidationResult->isLegacy, $idValidationResult->offsetGet('is_legacy'));
        $this->assertSame($resultRace->value, $idValidationResult->offsetGet('race_indicator'));
    }

    /**
     * Tests that an invalid ID returns consistent results across all methods.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function invalidIdConsistencyAcrossMethods(): void
    {
        $invalidId = '0000000000000';

        $idValidationResult = SouthAfricanIDValidator::extractInfo($invalidId);
        $dateComponents = SouthAfricanIDValidator::extractDateComponents($invalidId);
        $gender = SouthAfricanIDValidator::extractGender($invalidId);
        $citizenship = SouthAfricanIDValidator::extractCitizenship($invalidId);

        $this->assertFalse($idValidationResult->valid, 'extractInfo must mark invalid ID as invalid');
        $this->assertNull(
            $idValidationResult->dateComponents,
            'Invalid ID should have no date components in extractInfo',
        );
        $this->assertNull($idValidationResult->gender, 'Invalid ID should have no gender in extractInfo');
        $this->assertNull($idValidationResult->citizenship, 'Invalid ID should have no citizenship in extractInfo');
        $this->assertNull($dateComponents, 'extractDateComponents should return null for invalid date');
        $this->assertSame('female', $gender, 'extractGender only checks length, not validity');
        $this->assertSame('south_african_citizen', $citizenship, 'extractCitizenship only checks length and digit');
    }

    /**
     * Tests that the DTO gender enum matches the string method.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function genderEnumMatchesStringMethod(): void
    {
        // Female: 8701104000083
        $femaleId = '8701104000083';

        $idValidationResult = SouthAfricanIDValidator::extractInfo($femaleId);
        $this->assertTrue($idValidationResult->valid, 'Female ID must be valid');
        $femaleGender = $idValidationResult->gender;
        $this->assertInstanceOf(GenderInterface::class, $femaleGender, 'Valid ID must have gender');
        $this->assertSame(Gender::Female, $femaleGender);
        $this->assertSame('female', $femaleGender->value);
        $this->assertSame('female', SouthAfricanIDValidator::extractGender($femaleId));

        // Male: 8701105800085
        $maleId = '8701105800085';
        $infoMale = SouthAfricanIDValidator::extractInfo($maleId);
        $maleGender = $infoMale->gender;
        $this->assertInstanceOf(GenderInterface::class, $maleGender, 'Valid ID must have gender');
        $this->assertSame(Gender::Male, $maleGender);
        $this->assertSame('male', $maleGender->value);
        $this->assertSame('male', SouthAfricanIDValidator::extractGender($maleId));
    }
}
