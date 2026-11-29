<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the citizenship and gender helper methods of the IDValidationResult DTO.
 */
final class IDValidationResultHelperTest extends TestCase
{
    /**
     * Tests isSouthAfricanCitizen helper.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isSouthAfricanCitizen(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        // Valid SA citizen
        $citizenResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertTrue($citizenResult->isSouthAfricanCitizen());

        // Valid but not SA citizen (permanent resident)
        $residentResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::PermanentResident,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertFalse($residentResult->isSouthAfricanCitizen());

        // Invalid result
        $invalidResult = IDValidationResult::invalid();
        $this->assertFalse($invalidResult->isSouthAfricanCitizen());
    }

    /**
     * Tests isMale helper.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isMale(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        // Valid male
        $maleResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertTrue($maleResult->isMale());

        // Valid female
        $femaleResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Female,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertFalse($femaleResult->isMale());

        // Invalid result
        $invalidResult = IDValidationResult::invalid();
        $this->assertFalse($invalidResult->isMale());
    }

    /**
     * Tests isFemale helper.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isFemale(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        // Valid female
        $femaleResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Female,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertTrue($femaleResult->isFemale());

        // Valid male
        $maleResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertFalse($maleResult->isFemale());

        // Invalid result
        $invalidResult = IDValidationResult::invalid();
        $this->assertFalse($invalidResult->isFemale());
    }

    /**
     * Tests isSouthAfricanCitizen with refugee citizenship returns false.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isSouthAfricanCitizenWithRefugee(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');
        $idValidationResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::Refugee,
            raceIndicator: RaceIndicator::Unspecified,
        );

        $this->assertFalse($idValidationResult->isSouthAfricanCitizen());
    }

    /**
     * Tests isMale and isFemale return false when valid is false even with gender set.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function genderHelpersRequireValidTrue(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        // Invalid result with Male gender should still return false for isMale
        $invalidMale = new IDValidationResult(
            valid: false,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertFalse($invalidMale->isMale());
        $this->assertFalse($invalidMale->isFemale());

        // Invalid result with Female gender should still return false for isFemale
        $invalidFemale = new IDValidationResult(
            valid: false,
            dateComponents: $dateComponents,
            gender: Gender::Female,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );
        $this->assertFalse($invalidFemale->isFemale());
        $this->assertFalse($invalidFemale->isMale());
    }

    /**
     * Tests isSouthAfricanCitizen returns false when valid is false even with citizenship set.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isSouthAfricanCitizenRequiresValidTrue(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $idValidationResult = new IDValidationResult(
            valid: false,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::SouthAfricanCitizen,
            raceIndicator: RaceIndicator::Unspecified,
        );

        $this->assertFalse($idValidationResult->isSouthAfricanCitizen());
    }
}
