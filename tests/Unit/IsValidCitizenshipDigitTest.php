<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Tests that only '0', '1' and '2' in the 11th position are accepted as a citizenship digit.
 */
#[CoversMethod(Citizenship::class, 'fromDigit')]
final class IsValidCitizenshipDigitTest extends TestCase
{
    /**
     * Characters that must never be accepted as a citizenship digit.
     */
    private const array INVALID_CHARACTERS = [
        '3',
        '4',
        '5',
        '6',
        '7',
        '8',
        '9',
        'A',
        'B',
        'Z',
    ];

    /**
     * Tests that '0', '1' and '2' in the 11th position are accepted.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function validEleventhCharacter(): void
    {
        foreach (['0', '1', '2'] as $char) {
            $number = "1234567890{$char}";

            $this->assertInstanceOf(
                Citizenship::class,
                Citizenship::fromDigit($number[10]),
                sprintf('Expected %s to be a valid eleventh character', $char),
            );
        }
    }

    /**
     * Tests that any other digit or letter in the 11th position is rejected.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function invalidEleventhCharacter(): void
    {
        foreach (self::INVALID_CHARACTERS as $char) {
            // Build a 13-digit number with the test character at position 11
            $testNumber = "1234567890{$char}23";

            $this->assertNull(
                Citizenship::fromDigit($testNumber[10]),
                sprintf('Expected %s to be an invalid eleventh character', $char),
            );
        }
    }

    /**
     * Test that the check works correctly with exactly 13 digits.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function validLengthIdNumber(): void
    {
        $invalidNumber = '1234567890923';
        $validNumber = '1234567890023';

        $this->assertNull(
            Citizenship::fromDigit($invalidNumber[10]),
            'Expected ID with invalid citizenship digit (9) to be invalid',
        );
        $this->assertInstanceOf(
            Citizenship::class,
            Citizenship::fromDigit($validNumber[10]),
            'Expected ID with valid citizenship digit (0) to be valid',
        );
    }

    /**
     * Tests that only the 11th character is read, not the 10th.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function distinguishTenthFromEleventhCharacter(): void
    {
        $number = '123456789X0';

        $this->assertInstanceOf(
            Citizenship::class,
            Citizenship::fromDigit($number[10]),
            "Valid citizenship digit '0' at position 11 must pass: 123456789X0",
        );
    }
}
