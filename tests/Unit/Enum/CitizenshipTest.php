<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\Enum;

use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the Citizenship enum.
 */
final class CitizenshipTest extends TestCase
{
    /**
     * Tests that the enum has the correct values.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function enumValues(): void
    {
        $this->assertSame('south_african_citizen', Citizenship::SouthAfricanCitizen->value);
        $this->assertSame('permanent_resident', Citizenship::PermanentResident->value);
        $this->assertSame('refugee', Citizenship::Refugee->value);
    }

    /**
     * Tests fromDigit with valid digits.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromDigitValid(): void
    {
        $this->assertSame(Citizenship::SouthAfricanCitizen, Citizenship::fromDigit(digit: '0'));
        $this->assertSame(Citizenship::PermanentResident, Citizenship::fromDigit(digit: '1'));
        $this->assertSame(Citizenship::Refugee, Citizenship::fromDigit(digit: '2'));
    }

    /**
     * Tests fromDigit with invalid digits returns null.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromDigitInvalid(): void
    {
        $this->assertNull(Citizenship::fromDigit(digit: '3'));
        $this->assertNull(Citizenship::fromDigit(digit: '4'));
        $this->assertNull(Citizenship::fromDigit(digit: '5'));
        $this->assertNull(Citizenship::fromDigit(digit: '6'));
        $this->assertNull(Citizenship::fromDigit(digit: '7'));
        $this->assertNull(Citizenship::fromDigit(digit: '8'));
        $this->assertNull(Citizenship::fromDigit(digit: '9'));
    }

    /**
     * Tests fromDigit with non-digit characters.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromDigitNonDigit(): void
    {
        $this->assertNull(Citizenship::fromDigit(digit: 'a'));
        $this->assertNull(Citizenship::fromDigit(digit: ''));
        $this->assertNull(Citizenship::fromDigit(digit: '00'));
        $this->assertNull(Citizenship::fromDigit(digit: '-1'));
    }
}
