<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionClass;
use ReflectionException;
use ReflectionMethod;

use function array_keys;
use function array_merge;
use function class_exists;
use function current;
use function iterator_to_array;
use function sort;
use function str_replace;
use function strlen;
use function substr;

/**
 * Lists the tests and data sets that the golden files must mirror.
 */
final readonly class GoldenSuite
{
    /**
     * The test root that the golden files mirror.
     */
    private const string TESTS = __DIR__ . '/..';

    /**
     * The namespace of the classes under TESTS.
     */
    private const string TEST_NAMESPACE = 'MarjovanLier\\SouthAfricanIDValidator\\Tests\\';

    /**
     * The test folders whose tests the golden files mirror.
     */
    private const array SUITES = ['Unit', 'Feature'];

    /**
     * Lists the label of every test and data set in the mirrored folders, sorted, in the form
     * GoldenFixtures::label() gives.
     *
     * @return list<string>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::SUITES as $suite) {
            foreach (GoldenFixtures::files(self::TESTS . "/{$suite}", 'Test.php') as $file) {
                $testClass = str_replace(
                    search: '/',
                    replace: '\\',
                    subject: substr($file, strlen(self::TESTS) + 1, -4),
                );
                $class = self::TEST_NAMESPACE . $testClass;
                Assert::assertTrue(class_exists($class), "{$class} must exist");

                foreach (new ReflectionClass($class)->getMethods() as $method) {
                    foreach (self::dataSets($method) as $dataSet) {
                        $labels[] = "{$testClass}::{$method->getName()}#{$dataSet}";
                    }
                }
            }
        }

        sort($labels);

        return $labels;
    }

    /**
     * Lists the data sets that PHPUnit runs a method with: none for a method that is not a test, one
     * unnamed set for a test without a data provider, and the provider's keys otherwise.
     *
     * @return list<int|string>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     * @throws ReflectionException
     */
    private static function dataSets(ReflectionMethod $method): array
    {
        if ($method->getAttributes(Test::class) === []) {
            return [];
        }

        $providers = $method->getAttributes(DataProvider::class);
        if ($providers === []) {
            return [''];
        }

        $keys = [];
        foreach ($providers as $provider) {
            // The first argument of #[DataProvider] is the provider's method name.
            $provide = new ReflectionMethod($method->class, GoldenType::text(current($provider->getArguments())));
            $rows = GoldenType::rows($provide->invoke(object: null));
            $keys[] = array_keys(iterator_to_array($rows, preserve_keys: true));
        }

        return array_merge(...$keys);
    }
}
