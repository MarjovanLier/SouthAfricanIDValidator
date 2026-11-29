<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\Enum;

use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the Gender enum.
 */
final class GenderTest extends TestCase
{
    /**
     * Tests that the enum has the correct values.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function enumValues(): void
    {
        $this->assertSame('female', Gender::Female->value);
        $this->assertSame('male', Gender::Male->value);
    }

    /**
     * Tests fromSequenceNumber with female range (0-4999).
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromSequenceNumberFemale(): void
    {
        // Boundary: minimum female value
        $this->assertSame(Gender::Female, Gender::fromSequenceNumber(sequenceNumber: 0));

        // Middle of female range
        $this->assertSame(Gender::Female, Gender::fromSequenceNumber(sequenceNumber: 2500));

        // Boundary: maximum female value
        $this->assertSame(Gender::Female, Gender::fromSequenceNumber(sequenceNumber: 4999));
    }

    /**
     * Tests fromSequenceNumber with male range (5000-9999).
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromSequenceNumberMale(): void
    {
        // Boundary: minimum male value
        $this->assertSame(Gender::Male, Gender::fromSequenceNumber(sequenceNumber: 5000));

        // Middle of male range
        $this->assertSame(Gender::Male, Gender::fromSequenceNumber(sequenceNumber: 7500));

        // Boundary: maximum male value
        $this->assertSame(Gender::Male, Gender::fromSequenceNumber(sequenceNumber: 9999));
    }

    /**
     * Tests the boundary between female and male.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromSequenceNumberBoundary(): void
    {
        // Just below the boundary (female)
        $this->assertSame(Gender::Female, Gender::fromSequenceNumber(sequenceNumber: 4999));

        // At the boundary (male)
        $this->assertSame(Gender::Male, Gender::fromSequenceNumber(sequenceNumber: 5000));
    }

    /**
     * Tests numbers outside 0000-9999, which an ID cannot hold but the method accepts.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromSequenceNumberOutOfRange(): void
    {
        $this->assertSame(Gender::Female, Gender::fromSequenceNumber(sequenceNumber: -1));
        $this->assertSame(Gender::Male, Gender::fromSequenceNumber(sequenceNumber: 10_000));
    }
}
