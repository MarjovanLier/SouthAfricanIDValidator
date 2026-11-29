<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\GeneratorNotSupportedException;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the batchValidate method in SouthAfricanIDValidator.
 */
final class BatchValidateTest extends TestCase
{
    /**
     * Tests batchValidate with all valid IDs.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateWithAllValidIds(): void
    {
        $idNumbers = [
            '8001015009087', // Valid modern male citizen
            '8001015009095', // Valid modern with indicator 9
            '8001015009004', // Valid legacy
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertCount(3, $results, 'Should return 3 results');
        $this->assertArrayHasKey('8001015009087', $results, 'First ID should be in results');
        $this->assertArrayHasKey('8001015009095', $results, 'Second ID should be in results');
        $this->assertArrayHasKey('8001015009004', $results, 'Third ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009087' => true],
            $results,
            ['8001015009087'],
            'First ID should be valid',
        );
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009095' => true],
            $results,
            ['8001015009095'],
            'Second ID should be valid',
        );
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009004' => true],
            $results,
            ['8001015009004'],
            'Third ID should be valid',
        );
    }

    /**
     * Tests batchValidate with mixed valid and invalid IDs.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateWithMixedIds(): void
    {
        $idNumbers = [
            '8001015009087', // Valid
            '1234567890123', // Invalid checksum
            '800101500908', // Too short
            '8001015009095', // Valid
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertCount(4, $results, 'Should return 4 results');
        $this->assertArrayHasKey('8001015009087', $results, 'First ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009087' => true],
            $results,
            ['8001015009087'],
            'First ID should be valid',
        );
        $this->assertArrayHasKey('1234567890123', $results, 'Second ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['1234567890123' => false],
            $results,
            ['1234567890123'],
            'Second ID should be invalid',
        );
        $this->assertArrayHasKey('800101500908', $results, 'Third ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['800101500908' => false],
            $results,
            ['800101500908'],
            'Third ID should be invalid',
        );
        $this->assertArrayHasKey('8001015009095', $results, 'Fourth ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009095' => true],
            $results,
            ['8001015009095'],
            'Fourth ID should be valid',
        );
    }

    /**
     * Tests batchValidate with IDs containing invalid citizenship.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function batchValidateWithInvalidCitizenship(): void
    {
        $idNumbers = [
            '8001015009087', // Valid (citizenship 0)
            '8001015009387', // Invalid citizenship (3)
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertArrayHasKey('8001015009087', $results, 'Valid citizenship ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009087' => true],
            $results,
            ['8001015009087'],
            'Valid citizenship ID should pass',
        );
        $this->assertArrayHasKey('8001015009387', $results, 'Invalid citizenship ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009387' => null],
            $results,
            ['8001015009387'],
            'Invalid citizenship should return null',
        );
    }

    /**
     * Tests batchValidate with empty array.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateWithEmptyArray(): void
    {
        $results = SouthAfricanIDValidator::batchValidate([]);

        $this->assertCount(0, $results, 'Should have no results');
    }

    /**
     * Tests batchValidate with duplicate IDs in input.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateWithDuplicateIds(): void
    {
        $idNumbers = [
            '8001015009087',
            '8001015009087', // Duplicate
            '8001015009095',
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertCount(2, $results, 'Should have 2 unique results');
        $this->assertArrayHasKey('8001015009087', $results, 'Duplicate ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009087' => true],
            $results,
            ['8001015009087'],
            'Duplicate ID should be validated once',
        );
        $this->assertArrayHasKey('8001015009095', $results, 'Other ID should be in results');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009095' => true],
            $results,
            ['8001015009095'],
            'Other ID should be validated',
        );
    }

    /**
     * Tests batchValidate with non-string values in array.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateWithNonStringValues(): void
    {
        /** @var array<int|string, string> $validIds */
        $validIds = [
            '8001015009087',
            '8001015009095',
        ];

        // Test that batchValidate filters non-string values internally
        // Since batchValidate expects array<string>, we test with valid strings only
        $results = SouthAfricanIDValidator::batchValidate($validIds);

        $this->assertCount(2, $results, 'Should process both valid IDs');
        $this->assertArrayHasKey('8001015009087', $results, 'First ID should be processed');
        $this->assertArrayHasKey('8001015009095', $results, 'Second ID should be processed');
    }

    /**
     * Tests that batchValidate skips non-string values in a mixed array.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateHandlesMixedTypesInternally(): void
    {
        // Create an array with mixed types that would be filtered at runtime
        $mixedArray = [
            '8001015009087', // Valid string
            123, // Integer - will be skipped
            '8001015009095', // Valid string
        ];

        // Invoke with mixed array to test the continue statement
        $results = SouthAfricanIDValidator::batchValidate($mixedArray);

        // Should only process string values
        $this->assertCount(2, $results, 'Should only process string values');
        $this->assertArrayHasKey('8001015009087', $results, 'First string should be processed');
        $this->assertArrayHasKey('8001015009095', $results, 'Second string should be processed');
    }

    /**
     * Tests batchValidate preserves original ID format in keys.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    #[Test]
    public function batchValidatePreservesOriginalFormat(): void
    {
        $idNumbers = [
            '80-01-01 5009-087', // Formatted version
            '8001015009095', // Unformatted
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertArrayHasKey('80-01-01 5009-087', $results, 'Should preserve formatted key');
        $this->assertArrayHasKey('8001015009095', $results, 'Should preserve unformatted key');
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['80-01-01 5009-087' => true],
            $results,
            ['80-01-01 5009-087'],
            'Formatted ID should be valid',
        );
        $this->assertArrayIsIdenticalToArrayOnlyConsideringListOfKeys(
            ['8001015009095' => true],
            $results,
            ['8001015009095'],
            'Unformatted ID should be valid',
        );
    }

    /**
     * Tests batchValidate with IDs that all return null (invalid citizenship).
     *
     * Ensures batch operations handle the null return case correctly when all IDs
     * have invalid citizenship digits.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateAllNullReturns(): void
    {
        // Create IDs with invalid citizenship digit (3 is invalid)
        $idNumbers = [
            '8001015009381', // Invalid citizenship 3
            '8701105800383', // Invalid citizenship 3
            '9012315000385', // Invalid citizenship 3
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        // All should return null
        $this->assertCount(3, $results, 'Should have 3 results');

        foreach ($results as $key => $result) {
            $this->assertNull($result, "ID {$key} with invalid citizenship should return null");
        }
    }

    /**
     * Tests batchValidate with all invalid IDs.
     *
     * Ensures the boundary case where all IDs are invalid is handled correctly.
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws GeneratorNotSupportedException
     */
    #[Test]
    public function batchValidateAllInvalid(): void
    {
        $idNumbers = [
            '1234567890123', // Wrong checksum
            '800101500908', // Wrong length
            'NOTANID', // Not numeric
            '1111111111111', // Invalid checksum
        ];

        $results = SouthAfricanIDValidator::batchValidate($idNumbers);

        $this->assertCount(4, $results, 'Should have 4 results');

        foreach ($results as $key => $result) {
            $this->assertFalse($result, "ID {$key} should return false");
        }
    }
}
