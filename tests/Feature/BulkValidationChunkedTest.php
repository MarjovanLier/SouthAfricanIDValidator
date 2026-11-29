<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Feature tests for bulk validation that processes ID numbers in separate chunks.
 */
final class BulkValidationChunkedTest extends TestCase
{
    /**
     * Tests parallel validation simulation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function parallelValidationSimulation(): void
    {
        $chunks = [
            ['8701105800085', '3202295029085', '4806010046080'],
            ['3206015052087', '0809015019080', '1234567890123'],
            ['INVALID123456', '',              '8701105800086'],
        ];

        $allResults = [];

        // Simulate parallel processing of chunks
        foreach ($chunks as $chunkIndex => $chunk) {
            $chunkResults = [];

            foreach ($chunk as $id) {
                $chunkResults[$id] = SouthAfricanIDValidator::luhnIDValidate($id);
            }

            $allResults["chunk_{$chunkIndex}"] = $chunkResults;
        }

        // Verify all chunks processed correctly
        $this->assertCount(3, $allResults, 'Should have 3 chunks');

        // Count total valid/invalid
        $totalValid = 0;
        $totalInvalid = 0;

        foreach ($allResults as $allResult) {
            foreach ($allResult as $result) {
                if ($result === true) {
                    $totalValid++;
                    continue;
                }

                $totalInvalid++;
            }
        }

        $this->assertSame(5, $totalValid, 'Should have 5 valid IDs total');
        $this->assertSame(4, $totalInvalid, 'Should have 4 invalid IDs total');
    }
}
