<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use BackedEnum;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Enum\RaceIndicator;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;

/**
 * Gives the library enum case that an {"enum": class, "case": name, "value": value} value describes.
 */
final readonly class GoldenEnum
{
    /**
     * Gives the case with the recorded backing value, and checks that it has the recorded name. A class that
     * is not one of the library's enums fails the instance check.
     *
     * @param array<array-key, mixed> $value
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function decode(array $value): BackedEnum
    {
        $class = GoldenType::text(GoldenType::field($value, 'enum'));
        $backing = GoldenType::text(GoldenType::field($value, 'value'));
        $case = GoldenType::backedEnum(match ($class) {
            Gender::class => Gender::tryFrom($backing),
            Citizenship::class => Citizenship::tryFrom($backing),
            RaceIndicator::class => RaceIndicator::tryFrom($backing),
            default => null,
        });
        Assert::assertSame(GoldenType::text(GoldenType::field($value, 'case')), $case->name);

        return $case;
    }
}
