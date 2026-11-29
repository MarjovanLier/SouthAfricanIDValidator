<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use InvalidArgumentException;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the DateComponents DTO.
 */
final class DateComponentsTest extends TestCase
{
    /**
     * Tests constructor and property access.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function constructorAndProperties(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->assertSame('80', $dateComponents->year);
        $this->assertSame('01', $dateComponents->month);
        $this->assertSame('15', $dateComponents->day);
    }

    /**
     * Tests fromArray factory method.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function fromArray(): void
    {
        $data = ['year' => '95', 'month' => '12', 'day' => '25'];
        $dateComponents = DateComponents::fromArray($data);

        $this->assertSame('95', $dateComponents->year);
        $this->assertSame('12', $dateComponents->month);
        $this->assertSame('25', $dateComponents->day);
    }

    /**
     * Tests toArray method.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function toArray(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $expected = ['year' => '80', 'month' => '01', 'day' => '15'];
        $this->assertSame($expected, $dateComponents->toArray());
    }

    /**
     * Tests ArrayAccess offsetExists.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function offsetExists(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->assertTrue($dateComponents->offsetExists('year'));
        $this->assertTrue($dateComponents->offsetExists('month'));
        $this->assertTrue($dateComponents->offsetExists('day'));
        $this->assertFalse($dateComponents->offsetExists('invalid'));
        // Offsets are compared strictly, so case and type must match.
        $this->assertFalse($dateComponents->offsetExists('YEAR'));
        $this->assertFalse($dateComponents->offsetExists(0));
        $this->assertFalse($dateComponents->offsetExists(offset: null));
    }

    /**
     * Tests ArrayAccess offsetGet for valid offsets.
     *
     * offsetGet is called directly, because mago does not see exceptions thrown through array syntax.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function offsetGetValid(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->assertSame('80', $dateComponents->offsetGet('year'));
        $this->assertSame('01', $dateComponents->offsetGet('month'));
        $this->assertSame('15', $dateComponents->offsetGet('day'));
    }

    /**
     * Tests ArrayAccess offsetGet for invalid offset throws exception.
     *
     * @throws InvalidArgumentException
     */
    #[Test]
    public function offsetGetInvalid(): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Invalid offset "invalid". Valid offsets are: year, month, day.');

        $dateComponents->offsetGet('invalid');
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
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $dateComponents->offsetGet($offset);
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
        yield 'boolean offset shows 1' => [true, 'Invalid offset "1".'];
        // Non-scalar uses gettype()
        yield 'array offset shows type' => [['invalid'], 'Invalid offset "array".'];
        yield 'null offset shows type' => [null, 'Invalid offset "NULL".'];
        // Boolean false becomes an empty string when cast to string
        yield 'false offset shows empty' => [false, 'Invalid offset "".'];
        yield 'zero offset shows zero' => [0, 'Invalid offset "0".'];
    }
}
