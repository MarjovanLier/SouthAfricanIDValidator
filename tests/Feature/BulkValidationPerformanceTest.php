<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function array_map;
use function count;
use function in_array;
use function max;
use function memory_get_usage;
use function microtime;
use function sprintf;
use function str_pad;
use function substr;

use const STR_PAD_LEFT;

/**
 * Feature tests for the speed, memory use and progress reporting of bulk validation.
 */
final class BulkValidationPerformanceTest extends TestCase
{
    /**
     * Tests performance with large dataset validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function largeDatasetPerformance(): void
    {
        // Generate test dataset
        $validIds = [
            '8701105800085',
            '3202295029085',
            '4806010046080',
            '3206015052087',
            '0809015019080',
        ];

        $dataset = [];
        $recordIndex = 0;

        // Create 10,000 records (mix of valid and invalid): 2,000 rounds over the 5 valid IDs, so each record
        // uses the valid ID at its index modulo 5
        for ($round = 0; $round < 2_000; $round++) {
            foreach ($validIds as $validId) {
                $recordKind = $recordIndex % 3;
                $dataset[] = match ($recordKind) {
                    // Utilise a valid ID
                    0 => $validId,
                    // Generate invalid ID with wrong checksum
                    1 => substr($validId, offset: 0, length: -1) . '9',
                    // Generate completely invalid ID
                    default => str_pad((string) $recordIndex, length: 13, pad_string: '0', pad_type: STR_PAD_LEFT),
                };
                $recordIndex++;
            }
        }

        $startTime = microtime(as_float: true);
        $results = array_map(SouthAfricanIDValidator::luhnIDValidate(...), $dataset);
        $endTime = microtime(as_float: true);

        $validCount = count(array_filter($results, static fn(?bool $result): bool => $result === true));
        $invalidCount = count($results) - $validCount;
        $totalTime = $endTime - $startTime;

        // Performance assertions
        $this->assertLessThan(
            1.0,
            $totalTime,
            sprintf('Validation of 10,000 IDs took too long: %.3f seconds', $totalTime),
        );

        // Accuracy assertions
        $this->assertGreaterThan(3000, $validCount, 'Should have ~3,333 valid IDs');
        $this->assertLessThan(3500, $validCount, 'Should have ~3,333 valid IDs');
        $this->assertGreaterThan(6500, $invalidCount, 'Should have ~6,667 invalid IDs');
        $this->assertLessThan(7000, $invalidCount, 'Should have ~6,667 invalid IDs');
    }

    /**
     * Tests memory usage during bulk validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function memoryUsageDuringBulkValidation(): void
    {
        $initialMemory = memory_get_usage();
        $peakMemory = $initialMemory;

        // Validate 1000 IDs and track memory
        for ($i = 0; $i < 1000; $i++) {
            // A fixed spread of 13-digit numbers, not random ones, so the golden file for this test can be
            // recorded again.
            $idNumber = str_pad(
                (string) (1_000_000_000_000 + (($i * 7_777_777_777_777) % 9_000_000_000_000)),
                length: 13,
                pad_string: '0',
                pad_type: STR_PAD_LEFT,
            );
            SouthAfricanIDValidator::luhnIDValidate($idNumber);

            if (($i % 100) === 0) {
                $currentMemory = memory_get_usage();
                $peakMemory = max($peakMemory, $currentMemory);
            }
        }

        $memoryIncrease = $peakMemory - $initialMemory;

        // Memory should not increase significantly (less than 1MB)
        $this->assertLessThan(
            1024 * 1024,
            $memoryIncrease,
            sprintf('Memory usage increased by %.2f MB', ((float) $memoryIncrease / 1024.0) / 1024.0),
        );
    }

    /**
     * Tests validation with progress tracking.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function validationWithProgressTracking(): void
    {
        $totalRecords = 100;
        // A valid ID is used every 3rd record. Picking it by index modulo 3 always gave the first of three
        // valid IDs, so only that one is kept.
        $validId = '8701105800085';

        // Process records and track progress at checkpoints
        $progress = [];
        $checkpoints = [24, 49, 74, 99]; // 25%, 50%, 75%, 100%
        $validSoFar = 0;

        for ($i = 0; $i < $totalRecords; $i++) {
            $idNumber = "INVALID{$i}";

            if (($i % 3) === 0) {
                $idNumber = $validId;
                $validSoFar++;
            }

            SouthAfricanIDValidator::luhnIDValidate($idNumber);

            if (in_array($i, $checkpoints, strict: true)) {
                $processed = $i + 1;
                $progress[] = [
                    'percentage' => ((float) $processed / (float) $totalRecords) * 100.0,
                    'processed' => $processed,
                    'valid_so_far' => $validSoFar,
                ];
            }
        }

        // Validate that progress checkpoints are correct
        $expectedCheckpoints = [['First', 25.0], ['Second', 50.0], ['Third', 75.0], ['Final', 100.0]];

        foreach ($expectedCheckpoints as $index => [$checkpointName, $expectedPercentage]) {
            $progressEntry = $progress[$index] ?? null;
            $this->assertNotNull($progressEntry, "Progress entry {$index} must exist");
            $this->assertArrayHasKey('percentage', $progressEntry, 'Progress entry must have percentage');
            $this->assertSame(
                $expectedPercentage,
                $progressEntry['percentage'],
                "{$checkpointName} checkpoint must be at {$expectedPercentage}%",
            );
        }

        $this->assertCount(4, $progress, 'Must have 4 progress checkpoints');
    }
}
