<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use BadMethodCallException;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Unit tests that the DateComponents DTO rejects every write through ArrayAccess.
 *
 * The ArrayAccess methods are called directly, because mago does not see exceptions thrown through array syntax.
 */
final class DateComponentsImmutabilityTest extends TestCase
{
    /**
     * Tests that offsetSet always throws and describes the offset and value in the message.
     *
     * @param mixed  $offset          The offset to write; mixed because the interface types offsets as string.
     * @param mixed  $value           The value to write.
     * @param string $expectedMessage The text the exception message must contain.
     *
     * @return never
     *
     * @throws BadMethodCallException
     */
    #[Test]
    #[DataProvider('provideOffsetSetCases')]
    public function offsetSetThrowsException(mixed $offset, mixed $value, string $expectedMessage): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $dateComponents->offsetSet($offset, $value);
    }

    /**
     * Provides offsets and values to write, with the text each write puts in the error message.
     *
     * @return Iterator<string, array{mixed, mixed, string}>
     *
     * @psalm-impure
     */
    public static function provideOffsetSetCases(): Iterator
    {
        yield 'string offset and value' => ['year', '90', 'Cannot set "year" to "90": DateComponents is immutable.'];
        yield 'integer offset and value' => [0, 99, 'Cannot set "0" to "99": DateComponents is immutable.'];
        yield 'array value shows type' => [
            'year',
            ['invalid'],
            'Cannot set "year" to "array": DateComponents is immutable.',
        ];
    }

    /**
     * Tests that offsetUnset always throws and describes the offset in the message.
     *
     * @param mixed  $offset          The offset to unset; mixed because the interface types offsets as string.
     * @param string $expectedMessage The text the exception message must contain.
     *
     * @return never
     *
     * @throws BadMethodCallException
     */
    #[Test]
    #[DataProvider('provideOffsetUnsetCases')]
    public function offsetUnsetThrowsException(mixed $offset, string $expectedMessage): void
    {
        $dateComponents = new DateComponents(year: '80', month: '01', day: '15');

        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $dateComponents->offsetUnset($offset);
    }

    /**
     * Provides offsets to unset, with the text each one puts in the error message.
     *
     * @return Iterator<string, array{mixed, string}>
     *
     * @psalm-impure
     */
    public static function provideOffsetUnsetCases(): Iterator
    {
        yield 'string offset' => ['year', 'Cannot unset "year": DateComponents is immutable.'];
        yield 'integer offset' => [0, 'Cannot unset "0": DateComponents is immutable.'];
        yield 'object offset shows type' => [new stdClass(), 'Cannot unset "object": DateComponents is immutable.'];
    }
}
