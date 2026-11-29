<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Records how convertLegacyToModern treats formatted input.
 *
 * The method validates the sanitised digits but reads the race indicator and the first 11 characters from the
 * raw input, so a formatting character changes which characters it reads.
 */
final class ConvertLegacyToModernFormattingTest extends TestCase
{
    /**
     * Tests that formatted input whose 12th character is not a digit comes back unchanged.
     *
     * A space at the race position is not a legacy indicator.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function separatorAtRacePositionIsUnchanged(): void
    {
        $this->assertSame('800101 5009 004', SouthAfricanIDValidator::convertLegacyToModern('800101 5009 004'));
    }

    /**
     * Tests that a separator inside the first 11 characters is copied into the result.
     *
     * Records current behaviour: the check digit counts the hyphen as 0, so the result does not pass Luhn
     * validation.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function separatorInFirstElevenIsKept(): void
    {
        $result = SouthAfricanIDValidator::convertLegacyToModern('8001-015009004');

        $this->assertSame('8001-01500982', $result);
        $this->assertFalse(SouthAfricanIDValidator::luhnIDValidate($result));
    }

    /**
     * Tests how leading and trailing characters shift the raw positions the method reads.
     *
     * Records current behaviour: a leading space or a multibyte character moves the race indicator and is copied
     * into a result that is not a valid ID, while a trailing space is dropped.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function surroundingCharactersShiftRawPositions(): void
    {
        $this->assertSame(' 800101500984', SouthAfricanIDValidator::convertLegacyToModern(' 8001015009004'));
        $this->assertSame('8001015009087', SouthAfricanIDValidator::convertLegacyToModern('8001015009004 '));
        $this->assertSame(
            "\u{200B}8001015083",
            SouthAfricanIDValidator::convertLegacyToModern("\u{200B}8001015009004"),
        );
    }

    /**
     * Tests that a fullwidth digit is not read as a digit, so the input is too short.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fullwidthDigitReturnsNull(): void
    {
        $this->assertNull(SouthAfricanIDValidator::convertLegacyToModern("\u{FF18}001015009004"));
    }
}
