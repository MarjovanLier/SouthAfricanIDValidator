<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use InvalidArgumentException;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for reading the IDValidationResult DTO through ArrayAccess.
 */
final class IDValidationResultArrayAccessTest extends TestCase
{
    /**
     * Tests ArrayAccess offsetExists.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function offsetExists(): void
    {
        $idValidationResult = IDValidationResult::invalid();

        $this->assertTrue($idValidationResult->offsetExists('valid'));
        $this->assertTrue($idValidationResult->offsetExists('date_components'));
        $this->assertTrue($idValidationResult->offsetExists('gender'));
        $this->assertTrue($idValidationResult->offsetExists('citizenship'));
        $this->assertTrue($idValidationResult->offsetExists('is_legacy'));
        $this->assertTrue($idValidationResult->offsetExists('race_indicator'));
        $this->assertFalse($idValidationResult->offsetExists('invalid_key'));
        // Offsets are compared strictly, so case and type must match.
        $this->assertFalse($idValidationResult->offsetExists('VALID'));
        $this->assertFalse($idValidationResult->offsetExists(0));
        $this->assertFalse($idValidationResult->offsetExists(offset: null));
    }

    /**
     * Tests ArrayAccess offsetGet for valid offsets.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function offsetGetValid(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');
        $idValidationResult = new IDValidationResult(
            valid: true,
            dateComponents: $dateComponents,
            gender: Gender::Male,
            citizenship: Citizenship::Refugee,
            raceIndicator: RaceIndicator::Indian,
        );

        // ArrayAccess returns legacy-compatible values (strings, not enums)
        $this->assertTrue($idValidationResult->offsetGet('valid'));
        $this->assertSame(
            ['year' => '80', 'month' => '01', 'day' => '15'],
            $idValidationResult->offsetGet('date_components'),
        );
        $this->assertSame('male', $idValidationResult->offsetGet('gender'));
        $this->assertSame('refugee', $idValidationResult->offsetGet('citizenship'));
        $this->assertTrue($idValidationResult->offsetGet('is_legacy'));
        $this->assertSame('indian', $idValidationResult->offsetGet('race_indicator'));
    }

    /**
     * Tests ArrayAccess offsetGet for invalid offset throws exception.
     *
     * @throws InvalidArgumentException
     */
    #[Test]
    public function offsetGetInvalid(): void
    {
        $idValidationResult = IDValidationResult::invalid();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid offset "invalid_key".');

        $idValidationResult->offsetGet('invalid_key');
    }

    /**
     * Tests that offsetGet with a non-string offset names the offset or its type in the error message.
     *
     * @param mixed  $offset          The non-string offset; mixed because the interface types offsets as string.
     * @param string $expectedMessage The text the exception message must contain.
     *
     * @throws InvalidArgumentException
     */
    #[Test]
    #[DataProvider('provideNonStringOffsets')]
    public function offsetGetWithNonStringOffset(mixed $offset, string $expectedMessage): void
    {
        $idValidationResult = IDValidationResult::invalid();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $idValidationResult->offsetGet($offset);
    }

    /**
     * Provides non-string offsets with the text each one puts in the error message.
     *
     * @return Iterator<string, array{mixed, string}>
     *
     * @psalm-impure
     */
    public static function provideNonStringOffsets(): Iterator
    {
        yield 'integer offset shows integer' => [123, 'Invalid offset "123".'];
        // Boolean true becomes "1" when cast to string
        yield 'boolean offset shows value' => [true, 'Invalid offset "1".'];
        // Non-scalar uses gettype()
        yield 'array offset shows type' => [['test'], 'Invalid offset "array".'];
        yield 'null offset shows type' => [null, 'Invalid offset "NULL".'];
        // Boolean false becomes an empty string when cast to string
        yield 'false offset shows empty' => [false, 'Invalid offset "".'];
        yield 'zero offset shows zero' => [0, 'Invalid offset "0".'];
    }
}
