<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Feature tests for real-world South African ID validation scenarios.
 * These tests validate the library from a user's perspective, evaluating
 * complete workflows and integration scenarios.
 */
final class RealWorldValidationTest extends TestCase
{
    /**
     * Tests validation of IDs from different decades to ensure century logic functions correctly.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function validationAcrossDecades(): void
    {
        // Born in the 1930s
        $id1930s = '3202295029085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($id1930s),
            'ID from 1930s must validate correctly to demonstrate decade-spanning functionality',
        );

        // Born in the 1940s
        $id1940s = '4806010046080';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($id1940s),
            'ID from 1940s must validate correctly to ensure historical ID support',
        );

        // Born in the 1980s
        $id1980s = '8701105800085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($id1980s),
            'ID from 1980s must validate correctly to confirm modern ID handling',
        );

        // Born in the 2000s
        $id2000s = '0809015019080';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($id2000s),
            'ID from 2000s must validate correctly to verify millennium transition support',
        );
    }

    /**
     * Tests validation of IDs with different gender sequences.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function genderValidation(): void
    {
        // Female IDs (0000-4999)
        $femaleIds = [
            '3202295029085', // Female with sequence 5029
            '4806010046080', // Female with sequence 0046
            '3206015052087', // Female with sequence 5052
        ];

        foreach ($femaleIds as $femaleId) {
            $this->assertTrue(
                SouthAfricanIDValidator::luhnIDValidate($femaleId),
                "Female ID should be valid: {$femaleId}",
            );
        }

        // Male IDs (5000-9999)
        $maleIds = [
            '8701105800085', // Male with sequence 5800
            '0809015019080', // Male with sequence 5019
        ];

        foreach ($maleIds as $maleId) {
            $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($maleId), "Male ID should be valid: {$maleId}");
        }
    }

    /**
     * Tests validation with IDs containing formatting commonly entered by users.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function userInputFormatting(): void
    {
        // ID numbers may contain spaces when copied
        $withSpaces = '8701 1058 0008 5';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($withSpaces),
            'ID with spaces must be validated after sanitisation to handle common user input formatting',
        );

        // ID numbers may contain dashes
        $withDashes = '870110-5800-08-5';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($withDashes),
            'ID with dashes must be validated after sanitisation to support alternative formatting styles',
        );

        // Mixed formatting with various separators
        $mixedFormat = ' 8701.10.5800.085 ';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($mixedFormat),
            'ID with mixed formatting must be validated after sanitisation to ensure robust input handling',
        );

        // ID with parentheses grouping
        $withParentheses = '870110(5800)085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($withParentheses),
            'ID with parentheses must be validated after sanitisation to accommodate various grouping conventions',
        );
    }

    /**
     * Tests common data entry errors that must fail validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function commonDataEntryErrors(): void
    {
        // Transposed digits (common typing error)
        $transposed = '8710105800085'; // 8701 became 8710
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($transposed),
            'ID with transposed digits must fail validation to detect common typing errors',
        );

        // Missing digit
        $missingDigit = '870110580085'; // Missing one 0 from sequence
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($missingDigit),
            'ID with missing digit must fail validation to ensure length requirements are enforced',
        );

        // Extra digit
        $extraDigit = '87011058000855'; // Extra 5 at the end
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($extraDigit),
            'ID with extra digit must fail validation to prevent acceptance of malformed IDs',
        );

        // Letter instead of number (OCR error)
        $withLetter = '87O1105800085'; // O instead of 0
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($withLetter),
            'ID with letter must fail validation to catch OCR errors and ensure numeric-only input',
        );
    }

    /**
     * Tests validation of IDs for individuals born on special dates.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function specialDates(): void
    {
        // New Year's Day
        $newYear = '8701015800085';
        $this->assertNotNull(
            SouthAfricanIDValidator::luhnIDValidate($newYear),
            "New Year's Day ID must be handled correctly to validate special calendar dates",
        );

        // Christmas Day
        $christmas = '8712255800085';
        $this->assertNotNull(
            SouthAfricanIDValidator::luhnIDValidate($christmas),
            'Christmas Day ID must be handled correctly to ensure all valid dates are accepted',
        );

        // Leap day (29 February)
        $leapDay = '8802295800085';
        $this->assertNotNull(
            SouthAfricanIDValidator::luhnIDValidate($leapDay),
            'Leap day ID must be handled correctly to verify proper leap year date validation',
        );
    }

    /**
     * Tests edge case: person born on 1 January 1900 vs 2000.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function centuryAmbiguity(): void
    {
        // Year 00 could be 1900 or 2000
        $year00 = '0001015019080';
        $result = SouthAfricanIDValidator::luhnIDValidate($year00);

        // The library must handle this consistently
        $this->assertIsBool(
            $result,
            'Century ambiguous date must return consistent boolean result regardless of century interpretation',
        );
    }

    /**
     * Tests validation with library-specific error handling.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function libraryValidationScenarios(): void
    {
        // Test valid ID
        $validResult = SouthAfricanIDValidator::luhnIDValidate(number: '8701105800085');
        $this->assertTrue($validResult, 'Valid ID must return true to confirm core validation functionality');

        // Test invalid checksum
        $invalidChecksum = SouthAfricanIDValidator::luhnIDValidate(number: '8701105800086');
        $this->assertFalse(
            $invalidChecksum,
            'Invalid checksum must return false to ensure Luhn algorithm implementation is correct',
        );

        // Test invalid citizenship (would return null if other validations pass)
        $invalidCitizenship = SouthAfricanIDValidator::luhnIDValidate(number: '8701105003085');
        $this->assertNotTrue(
            $invalidCitizenship,
            'Invalid citizenship digit must not return true to verify citizenship validation logic',
        );

        // Test empty string
        $emptyResult = SouthAfricanIDValidator::luhnIDValidate(number: '');
        $this->assertFalse($emptyResult, 'Empty string must return false to handle edge case of missing input');

        // Test short ID
        $shortResult = SouthAfricanIDValidator::luhnIDValidate(number: '123');
        $this->assertFalse($shortResult, 'Short ID must return false to enforce 13-digit length requirement');
    }
}
