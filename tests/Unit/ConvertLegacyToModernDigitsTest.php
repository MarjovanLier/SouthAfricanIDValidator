<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\InvalidArgumentException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Verifies convertLegacyToModern for every legacy race indicator and every citizenship digit.
 */
final class ConvertLegacyToModernDigitsTest extends TestCase
{
    /**
     * Provides test data for all legacy race indicators (0-7).
     *
     * @return Iterator<int, array{non-empty-string, string}>
     *
     * @psalm-impure
     */
    public static function legacyRaceIndicatorProvider(): Iterator
    {
        yield ['80010150090', '0'];
        // White
        yield ['80010150090', '1'];
        // Cape Coloured
        yield ['80010150090', '2'];
        // Malay
        yield ['80010150090', '3'];
        // Griqua
        yield ['80010150090', '4'];
        // Chinese
        yield ['80010150090', '5'];
        // Indian
        yield ['80010150090', '6'];
        // Other Asian
        yield ['80010150090', '7'];
    }

    /**
     * Provides test data for different citizenship statuses.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function citizenshipProvider(): Iterator
    {
        yield ['0'];
        // South African citizen
        yield ['1'];
        // Permanent resident
        yield ['2'];
    }

    /**
     * Tests conversion of legacy IDs with all race indicators 0-7.
     *
     * @param non-empty-string $baseId        The first 11 digits of the ID.
     * @param string           $raceIndicator The race indicator digit.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws InvalidArgumentException
     */
    #[Test]
    #[DataProvider('legacyRaceIndicatorProvider')]
    public function convertAllLegacyRaceIndicators(string $baseId, string $raceIndicator): void
    {
        // Create a valid legacy ID with the given race indicator
        $idWithoutChecksum = $baseId . $raceIndicator;
        $checksum = ConvertLegacyToModernTest::calculateLuhnChecksum($idWithoutChecksum);
        $legacyId = $idWithoutChecksum . $checksum;

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertIsString($result, sprintf(
            'convertLegacyToModern should return a string for valid legacy ID with race indicator %s',
            $raceIndicator,
        ));
        $this->assertStringStartsWith($baseId, $result, 'The first 11 digits should remain unchanged');
        $this->assertSame('8', $result[11], sprintf('Race indicator %s should be changed to 8', $raceIndicator));
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            sprintf('The converted ID with original race indicator %s should pass Luhn validation', $raceIndicator),
        );
    }

    /**
     * Tests conversion with different citizenship statuses.
     *
     * @param string $citizenship The citizenship digit.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    #[DataProvider('citizenshipProvider')]
    public function convertWithDifferentCitizenshipStatuses(string $citizenship): void
    {
        $baseId = "8001015009{$citizenship}0";
        $checksum = ConvertLegacyToModernTest::calculateLuhnChecksum($baseId);
        $legacyId = $baseId . $checksum;

        $result = SouthAfricanIDValidator::convertLegacyToModern($legacyId);

        $this->assertIsString($result, sprintf(
            'convertLegacyToModern should return a string for ID with citizenship %s',
            $citizenship,
        ));
        $this->assertSame($citizenship, $result[10], 'Citizenship digit should remain unchanged');
        $this->assertSame('8', $result[11], 'Race indicator should be changed to 8');
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($result),
            sprintf('The converted ID with citizenship %s should pass Luhn validation', $citizenship),
        );
    }
}
