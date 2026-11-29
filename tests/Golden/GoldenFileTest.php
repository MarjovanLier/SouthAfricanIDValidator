<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use Iterator;
use MarjovanLier\SouthAfricanIDValidator\DTO\DateComponents;
use MarjovanLier\SouthAfricanIDValidator\DTO\IDValidationResult;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use MarjovanLier\SouthAfricanIDValidator\Internal\DateOfBirth;
use MarjovanLier\SouthAfricanIDValidator\Internal\IdentityNumber;
use MarjovanLier\SouthAfricanIDValidator\Internal\Luhn;
use MarjovanLier\SouthAfricanIDValidator\Internal\ValueDescriber;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use ReflectionException;

use function array_map;

/**
 * Golden file tests: every library call that the unit and feature tests make, kept as JSON with its outcome.
 *
 * The files in fixtures/ hold no PHP, so a port of the library to another language can replay them. Each
 * file mirrors one test class in tests/Unit or tests/Feature and holds one case per test and data set. A
 * case names the test class (relative to the Tests namespace), the test method and the data set (null for
 * a test without a data provider), and lists the library calls the test makes, in order. A repeat of an
 * identical call within one case is left out, because the library keeps no state. A call names the class,
 * then either the method ("__construct" for new) or the property it reads, the receiving object as "target"
 * for an instance call, the arguments in parameter order, and either the "result" or the exception that it
 * "throws" (class and message). GoldenEncoder describes how values are written.
 */
#[CoversClass(SouthAfricanIDValidator::class)]
#[CoversClass(IDValidationResult::class)]
#[CoversClass(DateComponents::class)]
#[CoversClass(Gender::class)]
#[CoversClass(Citizenship::class)]
#[CoversClass(RaceIndicator::class)]
#[CoversClass(IdentityNumber::class)]
#[CoversClass(Luhn::class)]
#[CoversClass(DateOfBirth::class)]
#[CoversClass(ValueDescriber::class)]
final class GoldenFileTest extends TestCase
{
    /**
     * Gives every golden case with its calls.
     *
     * @return Iterator<string, array{list<array<string, mixed>>}>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     *
     * @psalm-impure
     */
    public static function provideCases(): Iterator
    {
        foreach (GoldenFixtures::cases() as $case) {
            $calls = GoldenType::items(GoldenType::field($case, 'calls'));

            yield GoldenFixtures::label($case) => [array_map(GoldenType::record(...), $calls)];
        }
    }

    /**
     * Gives the recorded outcome for every recorded call of a case.
     *
     * @param list<array<string, mixed>> $calls
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    #[Test]
    #[DataProvider('provideCases')]
    public function replaysEveryCall(array $calls): void
    {
        $this->assertNotSame([], $calls, 'A golden case must record at least one call');

        foreach ($calls as $index => $call) {
            $this->assertSame(GoldenCall::outcome($call), GoldenCall::replay($call), "Call {$index}");
        }
    }

    /**
     * Holds a case for every test and data set in tests/Unit and tests/Feature, and nothing else.
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    #[Test]
    public function coversEveryTest(): void
    {
        $this->assertSame(GoldenSuite::labels(), GoldenFixtures::labels());
    }
}
