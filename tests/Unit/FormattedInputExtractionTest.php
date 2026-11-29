<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use InvalidArgumentException;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Verifies that the extraction methods read the digits of formatted input and ignore every other byte.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'extractInfo')]
#[CoversMethod(SouthAfricanIDValidator::class, 'extractDateComponents')]
#[CoversMethod(SouthAfricanIDValidator::class, 'extractCitizenship')]
#[CoversMethod(SouthAfricanIDValidator::class, 'wouldBeDuplicates')]
final class FormattedInputExtractionTest extends TestCase
{
    /**
     * Provides the valid ID 8001015009087 with bytes around it that are not digits.
     *
     * @return Iterator<string, array{string}>
     *
     * @psalm-impure
     */
    public static function provideFormattedIds(): Iterator
    {
        yield 'trailing NUL byte' => ["8001015009087\x00"];
        yield 'surrounding spaces' => [' 8001015009087 '];
        yield 'trailing tab and newline' => ["8001015009087\t\n"];
        yield 'leading zero-width space' => ["\u{200B}8001015009087"];
    }

    /**
     * Tests that every extraction method gives the same answer as for the plain ID.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    #[DataProvider('provideFormattedIds')]
    public function extractionIgnoresFormatting(string $idNumber): void
    {
        $this->assertTrue(SouthAfricanIDValidator::extractInfo($idNumber)->offsetGet('valid'));
        $this->assertSame(
            ['year' => '80', 'month' => '01', 'day' => '01'],
            SouthAfricanIDValidator::extractDateComponents($idNumber),
        );
        $this->assertSame('south_african_citizen', SouthAfricanIDValidator::extractCitizenship($idNumber));
        $this->assertTrue(SouthAfricanIDValidator::wouldBeDuplicates($idNumber, '8001015009095'));
    }

    /**
     * Tests that a fullwidth digit is not read as a digit, so the input has only 12 digits.
     *
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    public function fullwidthDigitIsNotRead(): void
    {
        $idNumber = "\u{FF18}001015009087";

        $this->assertFalse(SouthAfricanIDValidator::extractInfo($idNumber)->offsetGet('valid'));
        $this->assertNull(SouthAfricanIDValidator::extractDateComponents($idNumber));
        $this->assertNull(SouthAfricanIDValidator::extractCitizenship($idNumber));
        $this->assertFalse(SouthAfricanIDValidator::wouldBeDuplicates($idNumber, '8001015009095'));
    }
}
