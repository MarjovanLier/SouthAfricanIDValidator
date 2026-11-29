<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use MattSparks\BLNS\BLNS;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function addcslashes;
use function array_filter;
use function is_string;
use function sprintf;
use function str_repeat;
use function strlen;

use const PHP_INT_MAX;
use const PHP_INT_MIN;

/**
 * Tests the validator against the Big List of Naughty Strings.
 * Ensures the validator can handle malicious, unusual, and edge-case inputs safely.
 */
final class NaughtyStringsTest extends TestCase
{
    /**
     * Tests validation against all naughty strings.
     * None of these strings should cause exceptions or errors.
     * All should return false (invalid) or null (invalid citizenship).
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function naughtyStringsValidation(): void
    {
        // Skip non-string values
        foreach (array_filter(new BLNS()->getList(), is_string(...)) as $naughtyString) {
            // The validator should handle any input gracefully
            $result = SouthAfricanIDValidator::luhnIDValidate($naughtyString);

            // Result should be false or null, never true for naughty strings
            $this->assertNotTrue($result, sprintf('Naughty string must not validate as true: %s', addcslashes(
                $naughtyString,
                characters: "\0..\37",
            )));

            // Ensure no exceptions are thrown
            $this->assertContains(
                $result,
                [false, null],
                sprintf('Naughty string must return false or null: %s', addcslashes(
                    $naughtyString,
                    characters: "\0..\37",
                )),
            );
        }
    }

    /**
     * Tests specific categories of naughty strings that are relevant to ID validation.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function specificNaughtyStringCategories(): void
    {
        // Test SQL injection attempts
        $sqlInjectionStrings = [
            "1'; DROP TABLE users--",
            "' OR '1'='1",
            "1' OR '1' = '1",
            '1"; DROP TABLE users--',
            "1' OR 1=1--",
            "admin'--",
            "1' UNION SELECT NULL--",
        ];

        foreach ($sqlInjectionStrings as $sqlInjectionString) {
            $result = SouthAfricanIDValidator::luhnIDValidate($sqlInjectionString);
            $this->assertFalse($result, sprintf('SQL injection string must return false: %s', $sqlInjectionString));
        }

        // Test numeric edge cases
        $numericEdgeCases = [
            (string) PHP_INT_MAX,
            (string) PHP_INT_MIN,
            '999999999999999999999999999999',
            '-1234567890123',
            '1234567890123.0',
            '1,234,567,890,123',
            '١٢٣٤٥٦٧٨٩٠١٢٣', // Arabic numerals
            '12345678901२३', // Mixed with Devanagari
        ];

        foreach ($numericEdgeCases as $numericEdgeCase) {
            $result = SouthAfricanIDValidator::luhnIDValidate($numericEdgeCase);
            $this->assertNotTrue($result, sprintf('Numeric edge case must not validate as true: %s', $numericEdgeCase));
        }

        // Test Unicode and special characters
        $unicodeStrings = [
            '🎉🎊🎈🎁🎂🍰🎃🎄',
            '田中さんにあげて下さい',
            'ЁЂЃЄЅІЇЈЉЊЋЌЍЎЏАБВГДЕЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯабвгдежзийклмнопрстуфхцчшщъыьэюя',
            '󠀀󠀁󠀂󠀃󠀄󠀅󠀆󠀇󠀈󠀉',
            '\\u200B\\u200C\\u200D\\uFEFF', // Zero-width characters
        ];

        foreach ($unicodeStrings as $unicodeString) {
            $result = SouthAfricanIDValidator::luhnIDValidate($unicodeString);
            $this->assertFalse($result, sprintf('Unicode string must return false: %s', addcslashes(
                $unicodeString,
                characters: "\0..\37",
            )));
        }

        // Test strings that might cause parsing issues
        $parsingEdgeCases = [
            str_repeat(string: '1', times: 1_000_000), // Very long string
            '', // Empty string
            ' ', // Single space
            "\n\r\t", // Whitespace characters
            "\0\0\0\0\0\0\0\0\0\0\0\0\0", // Null bytes
            "\\\\\\\\\\\\\\\\\\\\\\\\\\", // Backslashes
        ];

        foreach ($parsingEdgeCases as $parsingEdgeCase) {
            $result = SouthAfricanIDValidator::luhnIDValidate($parsingEdgeCase);
            $this->assertNotTrue($result, sprintf(
                'Parsing edge case must not validate as true: %s',
                strlen($parsingEdgeCase) > 50
                    ? 'string of length ' . strlen($parsingEdgeCase)
                    : addcslashes($parsingEdgeCase, characters: "\0..\37"),
            ));
        }
    }
}
