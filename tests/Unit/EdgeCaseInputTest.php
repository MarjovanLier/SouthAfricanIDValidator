<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Exception;
use Iterator;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function bin2hex;
use function sprintf;
use function str_repeat;

/**
 * Unit tests for the edge case input handling in SouthAfricanIDValidator.
 */
#[CoversMethod(SouthAfricanIDValidator::class, 'luhnIDValidate')]
final class EdgeCaseInputTest extends TestCase
{
    /**
     * Provides various edge case inputs.
     *
     * @return Iterator<string, array{string, false}>
     *
     * @psalm-impure
     */
    public static function provideEdgeCaseInputs(): Iterator
    {
        yield 'empty string' => ['', false];
        yield 'single space' => [' ', false];
        yield 'multiple spaces' => ['     ', false];
        yield 'tab character' => ["\t", false];
        yield 'newline' => ["\n", false];
        yield 'mixed whitespace' => [" \t\n\r ", false];
        yield 'single digit' => ['1', false];
        yield 'two digits' => ['12', false];
        yield 'twelve digits' => ['123456789012', false];
        yield 'fourteen digits' => ['12345678901234', false];
        yield 'very long number' => [str_repeat(string: '1', times: 100), false];
        yield 'zero string' => ['0', false];
        yield 'thirteen zeros' => ['0000000000000', false];
        yield 'thirteen spaces' => ['             ', false];
        yield 'special chars only' => ['!@#$%^&*()_+-=', false];
        yield 'unicode digits' => ['႑႒႓႔႕႖႗႘႙႐႑႒႓', false];
        // Myanmar digits
        yield 'mixed unicode' => ['1234567890ñ23', false];
        yield 'null character' => ["\0", false];
        yield 'all null chars' => [str_repeat(string: "\0", times: 13), false];
    }

    /**
     * Tests that edge case inputs are handled correctly.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideEdgeCaseInputs')]
    public function edgeCaseInputs(string $input, bool $expected): void
    {
        $result = SouthAfricanIDValidator::luhnIDValidate($input);
        $this->assertSame(
            $expected,
            $result,
            // Hex keeps whitespace and control bytes readable in the failure message.
            sprintf('Edge case input should be handled: 0x%s', bin2hex($input)),
        );
    }

    /**
     * Tests whitespace handling with valid IDs.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function whitespaceWithValidId(): void
    {
        $validId = '8701105800085';

        // Leading whitespace
        $result = SouthAfricanIDValidator::luhnIDValidate("   {$validId}");
        $this->assertTrue($result, 'Valid ID with leading whitespace should be accepted after sanitisation');

        // Trailing whitespace
        $result = SouthAfricanIDValidator::luhnIDValidate("{$validId}   ");
        $this->assertTrue($result, 'Valid ID with trailing whitespace should be accepted after sanitisation');

        // Both
        $result = SouthAfricanIDValidator::luhnIDValidate("  {$validId}  ");
        $this->assertTrue($result, 'Valid ID with surrounding whitespace should be accepted after sanitisation');

        // Interspersed whitespace
        $result = SouthAfricanIDValidator::luhnIDValidate(number: '8701 1058 0008 5');
        $this->assertTrue($result, 'Valid ID with spaces should be accepted after sanitisation');
    }

    /**
     * Tests extremely long inputs.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function extremelyLongInputs(): void
    {
        // Very long string that contains a valid ID
        $validId = '8701105800085';
        $longPrefix = str_repeat(string: '9', times: 1000);
        $longSuffix = str_repeat(string: '0', times: 1000);

        $result = SouthAfricanIDValidator::luhnIDValidate($longPrefix . $validId . $longSuffix);
        $this->assertFalse($result, 'Extremely long input should be invalid');

        // Exactly 13 digits buried in non-numeric characters
        $mixed = "abc{$validId}xyz";
        $result = SouthAfricanIDValidator::luhnIDValidate($mixed);
        $this->assertTrue($result, 'Valid ID within non-numeric characters should be extracted and validated');
    }

    /**
     * Tests inputs with only non-numeric characters.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function nonNumericOnly(): void
    {
        $inputs = [
            'abcdefghijklm',
            'ABCDEFGHIJKLM',
            '!@#$%^&*()_+-',
            'Hello World!!',
            '.............',
            '-------------',
        ];

        foreach ($inputs as $input) {
            $result = SouthAfricanIDValidator::luhnIDValidate($input);
            $this->assertFalse($result, "Non-numeric input should be invalid: {$input}");
        }
    }

    /**
     * Tests boundary length cases.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function boundaryLengths(): void
    {
        // Test lengths from 0 to 20
        for ($i = 0; $i <= 20; $i++) {
            if ($i === 13) {
                continue; // Skip valid length
            }

            $number = str_repeat(string: '1', times: $i);
            $result = SouthAfricanIDValidator::luhnIDValidate($number);
            $this->assertFalse($result, sprintf('Length %d should be invalid', $i));
        }
    }

    /**
     * Tests mixed valid and invalid characters.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function mixedCharacters(): void
    {
        // Valid ID with each digit replaced by a letter
        $validId = '8701105800085';

        for ($i = 0; $i < 13; $i++) {
            $mixed = $validId;
            $mixed[$i] = 'X';
            $result = SouthAfricanIDValidator::luhnIDValidate($mixed);
            $this->assertFalse($result, sprintf('ID with letter at position %d should be invalid', $i));
        }
    }
}
