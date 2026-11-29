<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionException;
use Throwable;

use function array_intersect_key;
use function array_map;
use function class_exists;

/**
 * Makes a recorded golden call again and gives its outcome in the golden file form.
 */
final readonly class GoldenCall
{
    /**
     * Gives the recorded outcome of a call: its result, or the exception it threw.
     *
     * @param array<string, mixed> $call
     *
     * @return array<string, mixed>
     *
     * @psalm-pure
     */
    public static function outcome(array $call): array
    {
        return array_intersect_key($call, ['result' => true, 'throws' => true]);
    }

    /**
     * Makes the call and gives its outcome in the same form as outcome().
     *
     * @param array<string, mixed> $call
     *
     * @return array<string, mixed>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function replay(array $call): array
    {
        $class = GoldenType::text(GoldenType::field($call, 'class'));
        Assert::assertTrue(class_exists($class), "{$class} must exist");

        $arguments = array_map(GoldenValue::decode(...), GoldenType::items(GoldenType::field($call, 'arguments')));
        $target = self::target($call);

        try {
            return ['result' => GoldenEncoder::encode(GoldenInvocation::invoke($class, $call, $target, $arguments))];
        } catch (Throwable $throwable) {
            return ['throws' => ['class' => $throwable::class, 'message' => $throwable->getMessage()]];
        }
    }

    /**
     * Rebuilds the object that receives an instance call, and checks that it equals the recorded one.
     *
     * @param array<string, mixed> $call
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    private static function target(array $call): ?object
    {
        $hasTarget = GoldenType::has($call, 'target');
        if (!$hasTarget) {
            return null;
        }

        $target = GoldenValue::decodeObject(GoldenType::field($call, 'target'));
        Assert::assertSame(GoldenType::field($call, 'target'), GoldenEncoder::encode($target));

        return $target;
    }
}
