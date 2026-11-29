<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function array_filter;
use function array_key_exists;
use function count;
use function gettype;
use function is_string;
use function sprintf;

use const ARRAY_FILTER_USE_BOTH;

/**
 * Feature tests for bulk validation scenarios.
 * Tests the library's performance and accuracy when validating
 * large numbers of ID numbers, as would occur in batch imports
 * or data migration scenarios.
 */
final class BulkValidationTest extends TestCase
{
    /**
     * Tests bulk validation of multiple IDs.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function bulkIdValidation(): void
    {
        // Test data with mix of valid and invalid IDs
        $testIds = [
            '8701105800085', // Valid
            '3202295029085', // Valid
            '4806010046080', // Valid
            'INVALID123456', // Invalid - contains letters
            '', // Invalid - empty
            '870110580008', // Invalid - too short
        ];

        $validCount = 0;
        $invalidCount = 0;
        $errors = [];

        foreach ($testIds as $index => $idNumber) {
            if ($idNumber === '') {
                $invalidCount++;
                $errors[] = sprintf('Index %d: Empty ID number', $index);
                continue;
            }

            $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);

            if ($result === true) {
                $validCount++;
                continue;
            }

            $invalidCount++;
            $errors[] = sprintf('Index %d: Invalid ID number "%s"', $index, $idNumber);
        }

        $this->assertSame(3, $validCount, 'Must have 3 valid IDs');
        $this->assertSame(3, $invalidCount, 'Must have 3 invalid IDs');
        $this->assertCount(3, $errors, 'Must have 3 error messages');
    }

    /**
     * Tests validation with duplicate detection.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function duplicateDetection(): void
    {
        $ids = [
            '8701105800085',
            '3202295029085',
            '8701105800085', // Duplicate
            '4806010046080',
            '3202295029085', // Duplicate
            '3206015052087',
            '8701105800085', // Duplicate
        ];

        $validated = [];
        $duplicates = [];

        foreach ($ids as $id) {
            if (array_key_exists($id, $validated)) {
                $duplicates[] = $id;
                continue;
            }

            $result = SouthAfricanIDValidator::luhnIDValidate($id);
            $validated[$id] = $result;
        }

        $this->assertCount(4, $validated, 'Should have 4 unique IDs');
        $this->assertCount(3, $duplicates, 'Should have 3 duplicates');
        $this->assertSame(['8701105800085', '3202295029085', '8701105800085'], $duplicates);
    }

    /**
     * Tests error recovery during bulk validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function errorRecoveryDuringBulkValidation(): void
    {
        $dataset = [
            '8701105800085',
            null, // Null value
            '3202295029085',
            '', // Empty string
            '4806010046080',
            false, // Boolean
            '3206015052087',
            [], // Array
            '0809015019080',
        ];

        $results = [];
        $errors = [];

        foreach ($dataset as $index => $id) {
            // Record a type error for a non-string record and carry on with the next one
            if (!is_string($id)) {
                $errors[$index] = sprintf('ID must be string, %s given at index %d', gettype($id), $index);
                $results[$index] = false;
                continue;
            }

            $results[$index] = SouthAfricanIDValidator::luhnIDValidate($id);
        }

        $this->assertCount(9, $results, 'Should process all records');
        $this->assertCount(3, $errors, 'Should catch 3 type errors');

        // Count successful validations
        $validCount = count(array_filter(
            $results,
            static fn(?bool $result, int $index): bool => $result === true && !array_key_exists($index, $errors),
            ARRAY_FILTER_USE_BOTH,
        ));

        $this->assertSame(5, $validCount, 'Should have 5 valid IDs');
    }
}
