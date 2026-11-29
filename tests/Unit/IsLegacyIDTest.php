<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Unit tests for the isLegacyID method in SouthAfricanIDValidator.
 */
final class IsLegacyIDTest extends TestCase
{
    /**
     * Tests isLegacyID with legacy race indicators (0-7).
     *
     * @param string $raceIndicator The race indicator digit.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[DataProvider('legacyIndicatorProvider')]
    public function isLegacyIdWithLegacyIndicators(string $raceIndicator): void
    {
        $baseId = "80010150090{$raceIndicator}";
        $sum = 0;
        $double = true;
        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) $baseId[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        $checksum = (10 - ($sum % 10)) % 10;
        $idNumber = $baseId . $checksum;

        $result = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertTrue($result, sprintf('Race indicator %s should indicate legacy ID', $raceIndicator));
    }

    /**
     * Tests isLegacyID with modern race indicators (8-9).
     *
     * @param string $raceIndicator The race indicator digit.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    #[DataProvider('modernIndicatorProvider')]
    public function isLegacyIdWithModernIndicators(string $raceIndicator): void
    {
        $baseId = "80010150090{$raceIndicator}";
        $sum = 0;
        $double = true;
        for ($i = 11; $i >= 0; $i--) {
            $digit = (int) $baseId[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
            $double = !$double;
        }

        $checksum = (10 - ($sum % 10)) % 10;
        $idNumber = $baseId . $checksum;

        $result = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertFalse($result, sprintf('Race indicator %s should indicate modern ID', $raceIndicator));
    }

    /**
     * Provides legacy race indicator values (0-7).
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function legacyIndicatorProvider(): Iterator
    {
        yield ['0'];
        // White
        yield ['1'];
        // Cape Coloured
        yield ['2'];
        // Malay
        yield ['3'];
        // Griqua
        yield ['4'];
        // Chinese
        yield ['5'];
        // Indian
        yield ['6'];
        // Other Asian
        yield ['7'];
    }

    /**
     * Provides modern race indicator values (8-9).
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function modernIndicatorProvider(): Iterator
    {
        yield ['8'];
        // Standard modern format
        yield ['9'];
    }

    /**
     * Tests isLegacyID with invalid ID length.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isLegacyIdWithInvalidLength(): void
    {
        $idNumber = '123456789'; // Too short

        $result = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertFalse($result, 'Should return false for invalid length');
    }

    /**
     * Tests isLegacyID with non-numeric characters in legacy ID.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isLegacyIdWithNonNumericCharactersLegacy(): void
    {
        $idNumber = '80-01-01 5009-004'; // Valid legacy ID with formatting (race indicator 0)

        $result = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertTrue($result, 'Should identify legacy ID after sanitisation');
    }

    /**
     * Tests isLegacyID with non-numeric characters in modern ID.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isLegacyIdWithNonNumericCharactersModern(): void
    {
        $idNumber = '80-01-01 5009-087'; // Valid modern ID with formatting (race indicator 8)

        $result = SouthAfricanIDValidator::isLegacyID($idNumber);

        $this->assertFalse($result, 'Should identify modern ID after sanitisation');
    }

    /**
     * Tests isLegacyID with edge case empty string.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function isLegacyIdWithEmptyString(): void
    {
        $result = SouthAfricanIDValidator::isLegacyID(idNumber: '');

        $this->assertFalse($result, 'Should return false for empty string');
    }
}
