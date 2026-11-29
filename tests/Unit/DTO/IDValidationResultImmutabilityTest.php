<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit\DTO;

use BadMethodCallException;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Unit tests that writes and unsets through ArrayAccess are rejected, as the IDValidationResult DTO is immutable.
 *
 * The ArrayAccess methods are called directly, because mago does not see exceptions thrown through array syntax.
 */
final class IDValidationResultImmutabilityTest extends TestCase
{
    /**
     * Tests that offsetSet always throws (immutable) and describes the offset and value in the message.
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
        $idValidationResult = IDValidationResult::invalid();

        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $idValidationResult->offsetSet($offset, $value);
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
        yield 'string offset and boolean value' => [
            'valid',
            true,
            'Cannot set "valid" to "1": IDValidationResult is immutable.',
        ];
        yield 'integer offset and value shows integers' => [
            0,
            99,
            'Cannot set "0" to "99": IDValidationResult is immutable.',
        ];
        yield 'array value shows type' => [
            'valid',
            ['invalid'],
            'Cannot set "valid" to "array": IDValidationResult is immutable.',
        ];
    }

    /**
     * Tests that offsetUnset always throws (immutable) and describes the offset in the message.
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
        $idValidationResult = IDValidationResult::invalid();

        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessageIsOrContains($expectedMessage);

        $idValidationResult->offsetUnset($offset);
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
        yield 'string offset' => ['valid', 'Cannot unset "valid": IDValidationResult is immutable.'];
        yield 'integer offset shows integer' => [0, 'Cannot unset "0": IDValidationResult is immutable.'];
        yield 'object offset shows type' => [
            new stdClass(),
            'Cannot unset "object": IDValidationResult is immutable.',
        ];
    }
}
