<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function addcslashes;
use function sprintf;
use function substr;

use const PHP_EOL;
use const PHP_INT_MAX;

/**
 * Tests that a valid ID number surrounded or broken up by naughty characters is handled correctly.
 */
final class NaughtyStringsEmbeddedIdTest extends TestCase
{
    /**
     * Tests that valid IDs mixed with naughty characters are handled correctly.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function validIDsWithNaughtyCharacters(): void
    {
        $validId = '8701105800085';

        // Test valid ID with naughty prefixes that contain only non-numeric chars
        // These should sanitise to the valid ID and thus return true
        $nonNumericPrefixes = [
            "'; DROP TABLE--{$validId}",
            "\0\0\0{$validId}",
            "🎉🎊🎈{$validId}",
        ];

        foreach ($nonNumericPrefixes as $nonNumericPrefix) {
            $result = SouthAfricanIDValidator::luhnIDValidate($nonNumericPrefix);
            $this->assertTrue($result, sprintf('Valid ID with non-numeric prefix should sanitise and validate as true: %s', addcslashes(
                $nonNumericPrefix,
                characters: "\0..\37",
            )));
        }

        // Test valid ID with numeric prefixes that make it too long
        $numericPrefixTests = [
            "123{$validId}",
            "999{$validId}",
            PHP_INT_MAX . $validId,
        ];

        foreach ($numericPrefixTests as $numericPrefixTest) {
            $result = SouthAfricanIDValidator::luhnIDValidate($numericPrefixTest);
            $this->assertFalse($result, sprintf('Valid ID with numeric prefix must return false due to length: %s', substr(
                $numericPrefixTest,
                offset: 0,
                length: 50,
            )));
        }

        // Test valid ID with non-numeric suffixes
        // These should sanitise to the valid ID and thus return true
        $nonNumericSuffixes = [
            "{$validId}'; DROP TABLE--",
            "{$validId}\0\0\0",
            "{$validId}🎉🎊🎈",
        ];

        foreach ($nonNumericSuffixes as $nonNumericSuffix) {
            $result = SouthAfricanIDValidator::luhnIDValidate($nonNumericSuffix);
            $this->assertTrue($result, sprintf('Valid ID with non-numeric suffix should sanitise and validate as true: %s', addcslashes(
                $nonNumericSuffix,
                characters: "\0..\37",
            )));
        }

        // Test valid ID with numeric suffixes that make it too long
        $numericSuffixTests = [
            "{$validId}123",
            "{$validId}999",
            $validId . PHP_INT_MAX,
        ];

        foreach ($numericSuffixTests as $numericSuffixTest) {
            $result = SouthAfricanIDValidator::luhnIDValidate($numericSuffixTest);
            $this->assertFalse($result, sprintf('Valid ID with numeric suffix must return false due to length: %s', substr(
                $numericSuffixTest,
                offset: 0,
                length: 50,
            )));
        }

        // Test valid ID with non-numeric characters interspersed
        // These should sanitise to the valid ID and return true
        $interspersedTests = [
            "8701\x00105800085",
            "8701'105800085",
            '8701🎉105800085',
            '8701' . PHP_EOL . '105800085',
        ];

        foreach ($interspersedTests as $interspersedId) {
            $result = SouthAfricanIDValidator::luhnIDValidate($interspersedId);
            $this->assertTrue($result, sprintf('Valid ID with non-numeric characters interspersed should sanitise and validate: %s', addcslashes(
                $interspersedId,
                characters: "\0..\37",
            )));
        }

        // Test valid ID with numeric characters interspersed that corrupt the ID
        $numericInterspersed = [
            '87011905800085', // Extra digit makes it 14 chars
            '870199105800085', // Extra digits make it 15 chars
            '87001105800085', // Extra digit in date corrupts checksum
        ];

        foreach ($numericInterspersed as $interspersedId) {
            $result = SouthAfricanIDValidator::luhnIDValidate($interspersedId);
            $this->assertFalse($result, sprintf(
                'Valid ID with numeric characters interspersed must return false: %s',
                $interspersedId,
            ));
        }
    }
}
