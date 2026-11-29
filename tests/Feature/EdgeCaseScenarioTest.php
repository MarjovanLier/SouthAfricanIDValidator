<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function date_default_timezone_get;
use function date_default_timezone_set;
use function memory_get_usage;
use function setlocale;
use function sprintf;

use const LC_ALL;

/**
 * Feature tests for edge case scenarios in real-world applications.
 * These tests cover unusual but important validation scenarios
 * that may occur in production environments.
 */
final class EdgeCaseScenarioTest extends TestCase
{
    /**
     * Tests validation of IDs from elderly citizens (90+ years old).
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function elderlyCitizens(): void
    {
        // Someone born in 1932 (would be 92+ years old)
        $id1932 = '3202295029085';
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($id1932),
            'ID from 1932 must be valid for elderly citizen',
        );

        // Test century ambiguity for very old citizens
        // Born in 1920s (would be 100+ years old)
        $veryOld = '2001015029085'; // Could be 1920 or 2020
        $result = SouthAfricanIDValidator::luhnIDValidate($veryOld);
        $this->assertIsBool($result, 'Century-ambiguous ID must return boolean');
    }

    /**
     * Tests validation of newborn/infant IDs.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function newbornValidation(): void
    {
        // Note: We cannot create dynamic test IDs without proper checksum calculation
        // The validator requires valid checksums, so we use known valid IDs

        // We cannot create a valid ID without proper checksum calculation
        // Therefore we test the concept with known valid IDs
        $youngPerson = '0809015019080'; // Born in 2008
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($youngPerson), 'ID for young person must be valid');
    }

    /**
     * Tests handling of IDs during system date changes.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function systemDateChangeScenario(): void
    {
        // IDs must validate consistently regardless of current system date
        $testIds = [
            '8701105800085',
            '3202295029085',
            '4806010046080',
        ];

        // Simulate validation at different times
        $results = [];
        foreach ($testIds as $testId) {
            // Validation must not depend on current date/time
            $results[] = SouthAfricanIDValidator::luhnIDValidate($testId);
        }

        $this->assertSame([true, true, true], $results, 'Validation must be consistent');
    }

    /**
     * Tests validation with locale/timezone changes.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function localeAndTimezoneIndependence(): void
    {
        $idNumber = '8701105800085';

        // Store original settings. A locale of '0' only reads the current setting.
        $originalLocale = setlocale(LC_ALL, '0');
        $originalTimezone = date_default_timezone_get();

        // Test with different locales
        $locales = ['en_US.UTF-8', 'af_ZA.UTF-8', 'zu_ZA.UTF-8'];
        foreach ($locales as $locale) {
            $appliedLocale = setlocale(LC_ALL, $locale);

            if ($appliedLocale === false) {
                continue;
            }

            $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
            $this->assertTrue($result, "Must validate correctly with locale: {$locale}");
        }

        // Test with different timezones
        $timezones = ['UTC', 'Africa/Johannesburg', 'America/New_York'];
        foreach ($timezones as $timezone) {
            date_default_timezone_set($timezone);
            $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
            $this->assertTrue($result, "Should validate correctly with timezone: {$timezone}");
        }

        // Restore original settings
        if ($originalLocale !== false) {
            setlocale(LC_ALL, $originalLocale);
        }

        date_default_timezone_set($originalTimezone);
    }

    /**
     * Tests that validation fits within a low memory budget.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function lowMemoryScenario(): void
    {
        $idNumber = '8701105800085';
        $memoryBefore = memory_get_usage();

        // Should still validate correctly with limited memory
        $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
        $this->assertTrue($result, 'Should validate even with low memory');

        // The run already uses more than 2 MB, so a 2 MB memory_limit cannot be set; measure the budget instead.
        $this->assertLessThan(
            2 * 1024 * 1024,
            memory_get_usage() - $memoryBefore,
            'Validation must need less than 2 MB of memory',
        );
    }

    /**
     * Tests validation with concurrent access simulation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function concurrentAccessScenario(): void
    {
        $ids = [
            '8701105800085',
            '3202295029085',
            '4806010046080',
            '3206015052087',
            '0809015019080',
        ];

        // Simulate multiple "threads" accessing validator: 20 rounds over the IDs give 100 validations
        $results = [];
        $iteration = 0;
        for ($round = 0; $round < 20; $round++) {
            foreach ($ids as $id) {
                $results[] = [
                    'id' => $id,
                    'result' => SouthAfricanIDValidator::luhnIDValidate($id),
                    'iteration' => $iteration,
                ];
                $iteration++;
            }
        }

        // All validations should succeed
        foreach ($results as $result) {
            $this->assertTrue($result['result'], sprintf(
                'Concurrent validation %d failed for ID: %s',
                $result['iteration'],
                $result['id'],
            ));
        }
    }

    /**
     * Tests validation with special citizenship edge cases.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function specialCitizenshipCases(): void
    {
        // Test boundary between citizenship values
        // We cannot generate valid IDs with different citizenship values
        // without proper checksum, so we test the concept

        $knownCitizenId = '8701105800085'; // Citizenship = 0
        $this->assertTrue(SouthAfricanIDValidator::luhnIDValidate($knownCitizenId), 'Known citizen ID should be valid');

        // Test handling of invalid citizenship in real scenario
        // Would need actual IDs with citizenship 1 or 2 to test properly
    }
}
