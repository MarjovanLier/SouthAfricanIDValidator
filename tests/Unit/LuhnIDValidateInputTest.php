<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Verifies how luhnIDValidate treats non-numeric characters and formatted input.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'luhnIDValidate')]
final class LuhnIDValidateInputTest extends TestCase
{
    /**
     * Tests if non-numeric values at the 11th position are correctly invalidated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function nonNumericEleventhCharacter(): void
    {
        // X at the 11th position
        $idNumber = '8701105022X86';
        // As per your existing logic, this should return false
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf("ID number %s should be invalid due to non-numeric character 'X' at position 11", $idNumber),
        );
    }

    /**
     * Tests if string number inputs are correctly validated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function stringNumberInput(): void
    {
        $idNumber = '8701105800085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "String number input should be validated correctly: {$idNumber}",
        );
    }

    /**
     * Tests if non-integer values in the ID number are correctly invalidated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function nonIntegerValues(): void
    {
        $idNumber = '87011X5022086';
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            "ID with non-numeric character 'X' at position 6 should fail: {$idNumber}",
        );
    }

    /**
     * Tests that ID numbers with non-numeric characters are properly sanitised and validated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function idNumbersWithNonNumericCharacters(): void
    {
        // Valid ID with spaces - should be sanitised and validated
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8701 1058 0008 5'),
            "ID with spaces should be sanitised and validated: '8701 1058 0008 5'",
        );

        // Valid ID with dashes - should be sanitised and validated
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8701-10-5800-08-5'),
            "ID with dashes should be sanitised and validated: '8701-10-5800-08-5'",
        );

        // Valid ID with mixed special characters - should be sanitised and validated
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate(number: '8701.10(5800)085'),
            "ID with mixed special characters should be sanitised: '8701.10(5800)085'",
        );

        // Invalid ID with letters mixed in - should fail after sanitisation
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: 'ABC123DEF456'),
            "ID with letters mixed in should fail: 'ABC123DEF456' (only extracts: 123456)",
        );

        // All letters - should fail (empty after sanitisation)
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: 'ABCDEFGHIJKLM'),
            "ID with only letters should fail: 'ABCDEFGHIJKLM' (no digits to extract)",
        );

        // Empty string - should fail
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate(number: ''), 'Empty string should fail validation');

        // Only special characters - should fail (empty after sanitisation)
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate(number: '!@#$%^&*()_+-='),
            "String with only special characters should fail: '!@#$%^&*()_+-=' (no digits)",
        );
    }
}
