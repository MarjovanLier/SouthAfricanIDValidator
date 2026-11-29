<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use Closure;
use MarjovanLier\SouthAfricanIDValidator\Tests\Golden\GoldenEncoder;
use MarjovanLier\SouthAfricanIDValidator\Tests\Golden\GoldenInvocation;
use PHPUnit\Framework\Assert;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;
use Throwable;

use function array_map;
use function array_values;
use function class_exists;
use function in_array;
use function is_object;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Records every library call that the rewritten tests make, per test and data set.
 *
 * ClassCallRouter and ReceiverCallRouter route each call, in a copy of the tests, through this class. A call runs
 * through GoldenInvocation and its values are kept in the GoldenEncoder form, so GoldenFileTest replays exactly
 * what is recorded here.
 *
 * Only the rewritten tests call the public methods, so the analysers cannot see those calls.
 *
 * @psalm-api
 */
final class GoldenRecorder
{
    /**
     * The namespace of the library.
     */
    private const string LIBRARY = 'MarjovanLier\\SouthAfricanIDValidator\\';

    /**
     * The namespace of the tests, which is not part of the library.
     */
    private const string TESTS = self::LIBRARY . 'Tests\\';

    /**
     * The cases so far, by golden file path and then by test and data set.
     *
     * @var array<string, array<string, array{testClass: string, test: string, dataSet: int|string|null, calls: list<array<string, mixed>>}>>
     */
    private static array $cases = [];

    /**
     * The golden file path of the current case, or an empty string before the first test starts.
     */
    private static string $file = '';

    /**
     * The key of the current case within its golden file.
     */
    private static string $case = '';

    /**
     * Starts the case for one test and data set; the calls that follow belong to it.
     */
    public static function begin(string $class, string $test, int|string|null $dataSet): void
    {
        $testClass = substr($class, strlen(self::TESTS));
        self::$file = str_replace(search: '\\', replace: '/', subject: $testClass);
        self::$case = "{$test}#{$dataSet}";
        self::$cases[self::$file][self::$case] = [
            'testClass' => $testClass,
            'test' => $test,
            'dataSet' => $dataSet,
            'calls' => [],
        ];
    }

    /**
     * Gives the recorded cases, by golden file path.
     *
     * @return array<string, array<string, array{testClass: string, test: string, dataSet: int|string|null, calls: list<array<string, mixed>>}>>
     */
    public static function cases(): array
    {
        return self::$cases;
    }

    /**
     * Records a static call, or a constructor call when the method is __construct.
     *
     * @param array<array-key, mixed> $arguments
     *
     * @throws Throwable The exception the call throws, after it is recorded.
     */
    public static function callStatic(string $class, string $method, array $arguments): mixed
    {
        Assert::assertTrue(class_exists($class), "{$class} must exist");

        $reflectionClass = new ReflectionClass($class);
        $isConstructor = $method === '__construct';
        $function = $isConstructor ? $reflectionClass->getConstructor() : $reflectionClass->getMethod($method);
        // `new` of a class without a constructor has no parameters to order.
        $ordered = $function === null ? array_values($arguments) : PositionalArguments::order($function, $arguments);

        return self::run(['class' => $class, 'method' => $method], $class, target: null, arguments: $ordered);
    }

    /**
     * Gives a closure that records each call, for a first-class callable such as Foo::bar(...).
     *
     * @return Closure(mixed...): mixed
     */
    public static function callable(string $class, string $method): Closure
    {
        return (
            /**
             * @throws Throwable The exception the call throws, after it is recorded.
             */
            static fn(mixed ...$arguments): mixed => self::callStatic($class, $method, $arguments)
        );
    }

    /**
     * Records a method call on a library object; any other method call runs without a record.
     *
     * @param array<array-key, mixed> $arguments
     *
     * @throws Throwable The exception the call throws.
     */
    public static function callMethod(mixed $target, string $method, array $arguments): mixed
    {
        // A null-safe call on null gives null; the router sends both call forms here.
        if ($target === null) {
            return null;
        }

        if (!is_object($target)) {
            throw new RuntimeException("Cannot call {$method}() on a value that is not an object");
        }

        $reflectionMethod = new ReflectionMethod($target, $method);
        $ordered = PositionalArguments::order($reflectionMethod, $arguments);
        if (!self::isLibrary($target::class)) {
            return $reflectionMethod->invoke($target, ...$ordered);
        }

        $call = ['class' => $target::class, 'method' => $method, 'target' => GoldenEncoder::encode($target)];

        return self::run($call, $target::class, $target, $ordered);
    }

    /**
     * Records a property read on a library object; any other property read runs without a record.
     *
     * @throws Throwable The exception the read throws.
     */
    public static function property(mixed $target, string $name): mixed
    {
        if ($target === null) {
            return null;
        }

        if (!is_object($target)) {
            throw new RuntimeException("Cannot read {$name} on a value that is not an object");
        }

        if (!self::isLibrary($target::class)) {
            return new ReflectionProperty($target, $name)->getValue($target);
        }

        $call = ['class' => $target::class, 'property' => $name, 'target' => GoldenEncoder::encode($target)];

        return self::run($call, $target::class, $target, []);
    }

    /**
     * Runs a call, records its result or exception, and gives the result back to the test.
     *
     * @param array<string, mixed> $call
     * @param class-string         $class
     * @param list<mixed>          $arguments
     *
     * @throws Throwable The exception the call throws, after it is recorded.
     */
    private static function run(array $call, string $class, ?object $target, array $arguments): mixed
    {
        $call['arguments'] = array_map(GoldenEncoder::encode(...), $arguments);

        try {
            return self::result($call, GoldenInvocation::invoke($class, $call, $target, $arguments));
        } catch (Throwable $throwable) {
            $call['throws'] = ['class' => $throwable::class, 'message' => $throwable->getMessage()];
            self::add($call);

            throw $throwable;
        }
    }

    /**
     * Records a call with its result and gives the result back.
     *
     * @param array<string, mixed> $call
     */
    private static function result(array $call, mixed $result): mixed
    {
        self::add($call + ['result' => GoldenEncoder::encode($result)]);

        return $result;
    }

    /**
     * Adds a call to the current case.
     *
     * @param array<string, mixed> $call
     */
    private static function add(array $call): void
    {
        // A call before the first test starts (in a data provider) belongs to no case.
        if (self::$file === '') {
            return;
        }

        // The library keeps no state, so a repeat of an identical call within one case adds nothing.
        $calls = self::$cases[self::$file][self::$case]['calls'] ?? [];
        $isRepeat = in_array($call, $calls, strict: true);
        if ($isRepeat) {
            return;
        }

        self::$cases[self::$file][self::$case]['calls'][] = $call;
    }

    /**
     * Checks whether a class belongs to the library and not to its tests.
     *
     * @pure
     */
    private static function isLibrary(string $class): bool
    {
        return str_starts_with($class, self::LIBRARY) && !str_starts_with($class, self::TESTS);
    }
}
