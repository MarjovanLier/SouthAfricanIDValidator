<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function in_array;

/**
 * Unit tests for the IDValidationResult DTO.
 */
final class IDValidationResultTest extends TestCase
{
    /**
     * Tests constructor and property access for a valid result.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function constructorWithValidResult(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');
        $idValidationResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );

        $this->assertTrue($idValidationResult->valid);
        $this->assertSame($dateComponents, $idValidationResult->dateComponents);
        $this->assertSame(Gender::Male, $idValidationResult->gender);
        $this->assertSame(Citizenship::SouthAfricanCitizen, $idValidationResult->citizenship);
        $this->assertFalse($idValidationResult->isLegacy);
        $this->assertSame(RaceIndicator::Unspecified, $idValidationResult->raceIndicator);
    }

    /**
     * Tests the invalid() factory method.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function invalidFactory(): void
    {
        $idValidationResult = IDValidationResult::invalid();

        $this->assertFalse($idValidationResult->valid);
        $this->assertNull($idValidationResult->dateComponents);
        $this->assertNull($idValidationResult->gender);
        $this->assertNull($idValidationResult->citizenship);
        $this->assertFalse($idValidationResult->isLegacy);
        $this->assertNull($idValidationResult->raceIndicator);
    }

    /**
     * Tests that isLegacy follows the race indicator, for every indicator.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isLegacyFollowsRaceIndicator(): void
    {
        foreach (RaceIndicator::cases() as $raceIndicator) {
            $idValidationResult = new IDValidationResult(
                valid: true,
                dateComponents: null,
                gender: null,
                citizenship: null,
                raceIndicator: $raceIndicator,
            );

            // Every indicator except the two post-1994 ones (digits 8 and 9) is legacy.
            $isModern = in_array($raceIndicator, [RaceIndicator::Unspecified, RaceIndicator::Unknown], strict: true);

            $this->assertSame(!$isModern, $idValidationResult->isLegacy, $raceIndicator->name);
        }
    }

    /**
     * Tests toArray method returns correct legacy format.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function toArray(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');
        $idValidationResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Female,
            citizenship: Citizenship::PermanentResident,
            raceIndicator: RaceIndicator::White,
        );

        $expected = [
            'valid' => true,
            'date_components' => ['year' => '80', 'month' => '01', 'day' => '15'],
            'gender' => 'female',
            'citizenship' => 'permanent_resident',
            'is_legacy' => true,
            'race_indicator' => 'white',
        ];

        $this->assertSame($expected, $idValidationResult->toArray());
    }

    /**
     * Tests toArray with null values.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function toArrayWithNulls(): void
    {
        $idValidationResult = IDValidationResult::invalid();

        $expected = [
            'valid' => false,
            'date_components' => null,
            'gender' => null,
            'citizenship' => null,
            'is_legacy' => false,
            'race_indicator' => null,
        ];

        $this->assertSame($expected, $idValidationResult->toArray());
    }

    /**
     * Tests backwards compatibility with existing code patterns.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function backwardsCompatibility(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '01');
        $idValidationResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );

        // These patterns should work exactly as before
        $this->assertTrue($idValidationResult->offsetGet('valid'), 'ID should be valid');
        $dateParts = $idValidationResult->offsetGet('date_components');
        $this->assertIsArray($dateParts, 'Date components should be an array');
        $this->assertSame('80', $dateParts['year'], 'Year should be 80');
        $this->assertSame('male', $idValidationResult->offsetGet('gender'), 'Gender should be male');
        $this->assertSame(
            'south_african_citizen',
            $idValidationResult->offsetGet('citizenship'),
            'Should be SA citizen',
        );
        $this->assertFalse($idValidationResult->offsetGet('is_legacy'), 'Should not be legacy format');
    }
}
