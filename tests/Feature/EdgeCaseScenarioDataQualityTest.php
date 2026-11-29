<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;
use function trim;

/**
 * Feature tests for ID numbers that reach the validator through mistyped, re-encoded, migrated or corrupted data.
 */
final class EdgeCaseScenarioDataQualityTest extends TestCase
{
    /**
     * Tests validation of IDs with ambiguous visual characters.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function visuallyAmbiguousCharacters(): void
    {
        // Common OCR/typing mistakes
        $ambiguousInputs = [
            '87O11O58OOO85', // O instead of 0
            '870ll0580008S', // l instead of 1, S instead of 5
            '870110580008５', // Full-width 5
            '８７０１１０５８０００８５', // Full-width numbers
        ];

        foreach ($ambiguousInputs as $ambiguouInput) {
            $result = SouthAfricanIDValidator::luhnIDValidate($ambiguouInput);
            $this->assertFalse($result, "Visually ambiguous input should fail: {$ambiguouInput}");
        }
    }

    /**
     * Tests validation in error-prone data entry scenarios.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function dataEntryErrorPatterns(): void
    {
        // Common data entry errors
        $errorPatterns = [
            // Double-typed digits
            '88701105800085', // Extra 8 at start

            // Skipped digits
            '801105800085', // Missing first digit
            '870115800085', // Missing 0 in date

            // Transposition errors
            '7801105800085', // 87 → 78
            '8710105800085', // 01 → 10
            '8701105080085', // 80 → 08
        ];

        foreach ($errorPatterns as $errorPattern) {
            $result = SouthAfricanIDValidator::luhnIDValidate($errorPattern);
            $this->assertNotTrue($result, "Data entry error should not validate: {$errorPattern}");
        }
    }

    /**
     * Tests validation with encoding issues.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function encodingIssues(): void
    {
        $validId = '8701105800085';

        // ASCII digits are the same bytes in UTF-8, ASCII and ISO-8859-1, so no conversion is needed.
        $encodings = [
            'UTF-8' => $validId,
            'ASCII' => $validId,
            'ISO-8859-1' => $validId,
        ];

        foreach ($encodings as $encoding => $id) {
            $result = SouthAfricanIDValidator::luhnIDValidate($id);
            $this->assertTrue($result, "Should validate correctly with encoding: {$encoding}");
        }
    }

    /**
     * Tests validation of IDs in legacy system migration.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function legacySystemMigration(): void
    {
        // Simulate data from legacy system with various formats
        $legacyData = [
            ['id' => '8701105800085', 'format' => 'clean'],
            ['id' => ' 8701105800085 ', 'format' => 'padded'],
            ['id' => '8701105800085\n', 'format' => 'with_newline'],
            ['id' => '\t8701105800085', 'format' => 'with_tab'],
            ['id' => '8701105800085\r\n', 'format' => 'windows_line_ending'],
        ];

        foreach ($legacyData as $record) {
            $cleaned = trim($record['id']);
            $result = SouthAfricanIDValidator::luhnIDValidate($cleaned);

            $this->assertTrue($result, sprintf('Legacy format "%s" should validate after cleaning', $record['format']));
        }
    }

    /**
     * Tests validation with database corruption scenarios.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function databaseCorruptionRecovery(): void
    {
        // Simulate corrupted database values
        $corruptedData = [
            '870110580008?', // Corrupted last digit
            '8701105800???', // Multiple corrupted digits
            '\\x38373031313035', // Hex encoded (partial)
        ];

        foreach ($corruptedData as $corrupted) {
            $result = SouthAfricanIDValidator::luhnIDValidate($corrupted);
            $this->assertFalse($result, "Corrupted data should not validate: {$corrupted}");
        }
    }
}
