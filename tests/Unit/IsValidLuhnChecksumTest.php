<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\Internal\Luhn;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function sprintf;

/**
 * Tests the Luhn checksum validation.
 */
#[CoversMethod(Luhn::class, 'isValid')]
final class IsValidLuhnChecksumTest extends TestCase
{
    /**
     * Provides valid Luhn numbers for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideValidLuhnNumbers(): Iterator
    {
        yield ['1234567812345670'];
        yield ['26'];
        yield ['34'];
        yield ['42'];
        yield ['59'];
        yield ['67'];
        yield ['75'];
        yield ['83'];
        yield ['91'];
        yield ['109'];
        yield ['117'];
        yield ['125'];
        yield ['133'];
        yield ['141'];
        yield ['158'];
        yield ['166'];
        yield ['174'];
        yield ['182'];
        yield ['190'];
    }

    /**
     * Provides invalid Luhn numbers for testing.
     *
     * @return Iterator<int, array{string}>
     *
     * @psalm-impure
     */
    public static function provideInvalidLuhnNumbers(): Iterator
    {
        yield ['1234567812345678'];
        yield ['0a027398714'];
        yield ['79927a398714'];
        yield ['a123456781234567'];
        yield ['123456781234567a'];
        yield ['25'];
        yield ['1'];
        yield ['2'];
        yield ['3'];
        yield ['4'];
        yield ['5'];
        yield ['6'];
        yield ['7'];
        yield ['8'];
        yield ['9'];
        yield ['10'];
        yield ['11'];
        yield ['12'];
        yield ['13'];
        yield ['14'];
        yield ['15'];
        yield ['16'];
        yield ['17'];
        yield ['19'];
        yield ['20'];
        yield ['21'];
        yield ['191'];
        yield ['192'];
        yield ['193'];
        yield ['194'];
        yield ['195'];
        yield ['196'];
        yield ['197'];
        yield ['198'];
        yield ['199'];
        yield ['241'];
        yield ['242'];
    }

    /**
     * Provides numbers that must pass Luhn validation, each with a description.
     *
     * @return Iterator<int, array{string, string}>
     *
     * @psalm-impure
     */
    public static function provideDescribedValidNumbers(): Iterator
    {
        yield ['1234567812345670', 'Valid Luhn number with even digits'];
        // Edge cases and specific tests
        yield ['0', 'Minimum valid Luhn number'];
        yield ['18', 'Valid Luhn number, testing edge case'];
        yield ['79927398713', 'Testing PlusEqual mutation'];
        yield ['091', 'Testing ExactDoublingToNine mutation'];
    }

    /**
     * Provides numbers that must fail Luhn validation, each with a description.
     *
     * @return Iterator<int, array{string, string}>
     *
     * @psalm-impure
     */
    public static function provideDescribedInvalidNumbers(): Iterator
    {
        // Invalid Luhn numbers
        yield ['79927398714', 'Classic invalid Luhn number'];
        yield ['1234567812345678', 'Invalid Luhn number with even digits'];
        // Other specific cases
        yield ['123abc', 'Non-numeric string expected to fail'];
        yield ['4561231231234', 'Invalid number expected to fail'];
    }

    /**
     * Tests the Luhn validation method with valid Luhn numbers.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideValidLuhnNumbers')]
    public function validLuhnNumbers(string $number): void
    {
        $result = Luhn::isValid($number);

        $this->assertTrue($result, sprintf(
            "Number '%s' must pass Luhn checksum validation as it is a valid Luhn number",
            $number,
        ));
    }

    /**
     * Tests the Luhn validation method with invalid Luhn numbers.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideInvalidLuhnNumbers')]
    public function invalidLuhnNumbers(string $number): void
    {
        $result = Luhn::isValid($number);
        $this->assertFalse($result, sprintf(
            "Number '%s' must fail Luhn checksum validation as it is an invalid Luhn number",
            $number,
        ));
    }

    /**
     * Tests the Luhn validation method with valid Luhn numbers and verifies integer casting.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideValidLuhnNumbers')]
    public function validLuhnNumbersWithCastIntMutation(string $number): void
    {
        // Test to catch CastInt mutation
        $result = Luhn::isValid($number);
        $this->assertTrue($result, sprintf(
            "Number '%s' must be valid. Failure may indicate issues with integer casting.",
            $number,
        ));
    }

    /**
     * Tests the Luhn validation method with a number where not casting to int would fail the Luhn check
     *      due to string concatenation instead of arithmetic addition.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function stringDigitsAreSummedAsIntegers(): void
    {
        // Utilise a number where not casting to int would fail the Luhn check due to string concatenation instead of arithmetic addition.
        $number = '4111111111111111';
        // A valid Visa credit card number
        $result = Luhn::isValid($number);
        $this->assertTrue($result, 'Failed to handle string digits as integers correctly.');
    }

    /**
     * Tests the Luhn validation method with described numbers that must pass.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideDescribedValidNumbers')]
    public function describedValidNumber(string $number, string $description): void
    {
        $result = Luhn::isValid($number);
        $this->assertTrue($result, sprintf("Test case '%s' failed. Expected 'true'.", $description));
    }

    /**
     * Tests the Luhn validation method with described numbers that must fail.
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideDescribedInvalidNumbers')]
    public function describedInvalidNumber(string $number, string $description): void
    {
        $result = Luhn::isValid($number);
        $this->assertFalse($result, sprintf("Test case '%s' failed. Expected 'false'.", $description));
    }
}
