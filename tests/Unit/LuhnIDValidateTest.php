<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Verifies luhnIDValidate against data sets of valid, invalid and wrongly formatted ID numbers.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'luhnIDValidate')]
final class LuhnIDValidateTest extends TestCase
{
    /**
     * Provides a set of valid ID numbers.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideValidIDNumbers(): Iterator
    {
        yield ['8701105800085'];
        yield ['3202295029085'];
        yield ['4806010046080'];
        yield ['3206015052087'];
        yield ['0809015019080'];
    }

    /**
     * Provides a set of invalid ID numbers.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideInvalidIDNumbers(): Iterator
    {
        yield ['1234567890129'];
        yield ['9876543210186'];
    }

    /**
     * Provides a set of ID numbers with an all-zero date and therefore an invalid format.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideInvalidFormatIDNumbers(): Iterator
    {
        yield ['0000000000380'];
        yield ['0000000000480'];
        yield ['0000000000580'];
        yield ['0000000000680'];
        yield ['0000000000780'];
        yield ['0000000000880'];
        yield ['0000000000980'];
        yield ['0000000000380'];
        yield ['0000000000480'];
        yield ['0000000000580'];
        yield ['0000000000680'];
        yield ['0000000000780'];
        yield ['0000000000880'];
        yield ['0000000000980'];
    }

    /**
     * Tests if valid ID numbers are correctly validated.
     *
     * @param string $idNumber The ID number to validate.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideValidIDNumbers')]
    public function validIdNumbers(string $idNumber): void
    {
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf('ID number %s should be valid as it conforms to all South African ID requirements', $idNumber),
        );
    }

    /**
     * Tests if invalid ID numbers are correctly invalidated.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideInvalidIDNumbers')]
    public function invalidIdNumbers(string $idNumber): void
    {
        $this->assertFalse(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf('ID number %s should be invalid due to incorrect format or failed validation rules', $idNumber),
        );
    }

    /**
     * Tests if IDs with invalid format are correctly rejected.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideInvalidFormatIDNumbers')]
    public function invalidFormatIdNumbers(string $idNumber): void
    {
        $this->assertNull(
            SouthAfricanIDValidator::luhnIDValidate($idNumber),
            sprintf('ID number %s should return null due to invalid date format (all zeros)', $idNumber),
        );
    }
}
