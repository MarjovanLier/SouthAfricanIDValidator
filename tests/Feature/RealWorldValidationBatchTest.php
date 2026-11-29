<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function microtime;
use function sprintf;

/**
 * Real-world scenarios that validate many ID numbers in one run, such as imports, stored records and repeated checks.
 */
final class RealWorldValidationBatchTest extends TestCase
{
    /**
     * Tests batch validation scenario (e.g., validating a CSV import).
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function batchValidation(): void
    {
        $batch = [
            '8701105800085' => true,
            '3202295029085' => true,
            '4806010046080' => true,
            '3206015052087' => true,
            '0809015019080' => true,
            '1234567890123' => false,
            'ABCDEFGHIJKLM' => false,
            '8701105800086' => false, // Invalid checksum
            '' => false,
            '870110580008' => false, // Too short
        ];

        /** @var array<string, bool|null> $results */
        $results = [];
        foreach (array_keys($batch) as $id) {
            $idString = (string) $id;
            $results[$idString] = SouthAfricanIDValidator::luhnIDValidate($idString);
        }

        foreach ($batch as $id => $expected) {
            $idString = (string) $id;
            $this->assertArrayHasKey($idString, $results, sprintf('Result must exist for ID: %s', $idString));

            $actualResult = self::resultFor($results, $idString);
            $this->assertSame(
                $expected,
                $actualResult,
                sprintf(
                    'Batch validation failed for ID: %s - Expected %s but received %s',
                    $idString,
                    $expected ? 'valid' : 'invalid',
                    match ($actualResult) {
                        true => 'valid',
                        false => 'invalid',
                        null => 'null',
                    },
                ),
            );
        }
    }

    /**
     * Tests validation with citizenship status variations.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function citizenshipStatusValidation(): void
    {
        // All our test IDs have citizenship = 0 (SA citizen)
        $citizenIds = [
            '8701105800085',
            '3202295029085',
            '4806010046080',
            '3206015052087',
            '0809015019080',
        ];

        foreach ($citizenIds as $citizenId) {
            $result = SouthAfricanIDValidator::luhnIDValidate($citizenId);
            $this->assertTrue($result, sprintf(
                'South African citizen ID must validate correctly: %s to verify citizenship digit handling',
                $citizenId,
            ));
        }

        // Test with invalid citizenship (would return null if checksum was valid)
        $invalidCitizenship = '8701105003085'; // Citizenship = 3 (invalid)
        $result = SouthAfricanIDValidator::luhnIDValidate($invalidCitizenship);
        $this->assertNotTrue(
            $result,
            'Invalid citizenship digit (3) must cause validation failure to ensure proper citizenship validation',
        );
    }

    /**
     * Tests performance with repeated validations (caching scenario).
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function repeatedValidations(): void
    {
        $idNumber = '8701105800085';
        $iterations = 1000;

        // Validate same ID multiple times
        $startTime = microtime(as_float: true);
        for ($i = 0; $i < $iterations; $i++) {
            $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
            $this->assertTrue(
                $result,
                'ID must validate consistently across multiple iterations to demonstrate performance',
            );
        }

        $endTime = microtime(as_float: true);

        $totalTime = $endTime - $startTime;
        $avgTime = $totalTime / (float) $iterations;

        // Must execute rapidly (less than 1ms per validation)
        $this->assertLessThan(
            0.001,
            $avgTime,
            sprintf(
                'Average validation time exceeds performance threshold: %.6f seconds (must be under 1ms per validation)',
                $avgTime,
            ),
        );
    }

    /**
     * Tests validation with database storage scenario.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function databaseStorageScenario(): void
    {
        // Simulate database records
        $dbRecords = [
            ['id' => 1, 'id_number' => '8701105800085', 'name' => 'Test User 1'],
            ['id' => 2, 'id_number' => '3202295029085', 'name' => 'Test User 2'],
            ['id' => 3, 'id_number' => 'INVALID123456', 'name' => 'Test User 3'],
            ['id' => 4, 'id_number' => null, 'name' => 'Test User 4'],
            ['id' => 5, 'id_number' => '', 'name' => 'Test User 5'],
        ];

        $validRecords = [];
        $invalidRecords = [];

        foreach ($dbRecords as $dbRecord) {
            $idNumber = $dbRecord['id_number'];

            if ($idNumber === null || $idNumber === '') {
                $invalidRecords[] = $dbRecord;
                continue;
            }

            $isValid = SouthAfricanIDValidator::luhnIDValidate($idNumber);

            if ($isValid === true) {
                $validRecords[] = $dbRecord;
                continue;
            }

            $invalidRecords[] = $dbRecord;
        }

        $this->assertCount(
            2,
            $validRecords,
            'Database simulation must identify exactly 2 valid ID records from test dataset',
        );
        $this->assertCount(
            3,
            $invalidRecords,
            'Database simulation must identify exactly 3 invalid records (including null and empty values)',
        );
    }

    /**
     * Returns the stored result for an ID number, or null when the ID number has no entry.
     *
     * @param array<array-key, bool|null> $results  The results keyed by ID number; PHP stores all-digit keys as ints.
     * @param string                      $idNumber The ID number to look up.
     *
     * @psalm-pure
     */
    public static function resultFor(array $results, string $idNumber): ?bool
    {
        return $results[$idNumber] ?? null;
    }
}
