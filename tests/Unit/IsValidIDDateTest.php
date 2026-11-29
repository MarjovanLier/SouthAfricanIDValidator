<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function substr;

/**
 * Verifies isValidIDDate against valid and invalid YYMMDD date portions.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'isValidIDDate')]
#[CoversMethod(DateOfBirth::class, 'isValid')]
final class IsValidIDDateTest extends TestCase
{
    /**
     * Provides valid ID date portions for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideValidIDDates(): Iterator
    {
        yield ['880101'];
        yield ['990101'];
        yield ['000229'];
        yield ['010101'];
        yield ['181229'];
        yield ['200229'];
    }

    /**
     * Provides invalid ID date portions for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideInvalidIDDates(): Iterator
    {
        yield ['870230'];
        yield ['990230'];
        yield ['000230'];
        yield ['010299'];
        yield ['01013'];
        yield ['0110111'];
        yield ['170229'];
        yield ['180229'];
        yield ['190229'];
        yield ['87023a'];
        // Contains non-digit character
        yield ['a80101'];
        // The date parser throws on a NUL byte, so these must be rejected before it runs.
        yield ["80\x0001"];
        yield ["800101\x00"];
    }

    /**
     * Tests that every valid date portion passes validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideValidIDDates')]
    public function validIdDates(string $date): void
    {
        $year = substr($date, offset: 0, length: 2);
        $month = substr($date, offset: 2, length: 2);
        $day = substr($date, offset: 4, length: 2);

        $this->assertTrue(
            SouthAfricanIDValidator::isValidIDDate($date),
            sprintf('Valid date must pass validation: %s (YY=%s, MM=%s, DD=%s)', $date, $year, $month, $day),
        );
    }

    /**
     * Tests that every invalid date portion fails validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideInvalidIDDates')]
    public function invalidIdDates(string $date): void
    {
        $year = substr($date, offset: 0, length: 2);
        $month = substr($date, offset: 2, length: 2);
        $day = substr($date, offset: 4, length: 2);

        $this->assertFalse(
            SouthAfricanIDValidator::isValidIDDate($date),
            sprintf('Invalid date must fail validation: %s (YY=%s, MM=%s, DD=%s)', $date, $year, $month, $day),
        );
    }
}
