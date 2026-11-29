<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden;

use JsonException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;

use function array_map;
use function array_merge;
use function file_get_contents;
use function glob;
use function is_dir;
use function json_decode;
use function sort;
use function str_ends_with;

use const GLOB_NOSORT;
use const JSON_THROW_ON_ERROR;

/**
 * Reads the golden files.
 */
final readonly class GoldenFixtures
{
    /**
     * The golden files, one per test class.
     */
    private const string FIXTURES = __DIR__ . '/fixtures';

    /**
     * Reads the cases of every golden file.
     *
     * @return list<array<string, mixed>>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function cases(): array
    {
        return array_merge(...array_map(self::read(...), self::files(self::FIXTURES, '.json')));
    }

    /**
     * Names a case as "<test class>::<test>#<data set>", the form GoldenSuite gives.
     *
     * @param array<string, mixed> $case
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function label(array $case): string
    {
        $suffix = GoldenType::field($case, 'dataSet') === null
            ? ''
            : GoldenType::key(GoldenType::field($case, 'dataSet'));
        $testClass = GoldenType::text(GoldenType::field($case, 'testClass'));
        $test = GoldenType::text(GoldenType::field($case, 'test'));

        return "{$testClass}::{$test}#{$suffix}";
    }

    /**
     * Lists the label of every recorded case, sorted.
     *
     * @return list<string>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function labels(): array
    {
        $labels = array_map(self::label(...), self::cases());
        sort($labels);

        return $labels;
    }

    /**
     * Lists the files under a folder whose names end in the suffix.
     *
     * @return list<string>
     *
     * @throws Exception
     * @throws ExpectationFailedException
     */
    public static function files(string $directory, string $suffix): array
    {
        // Order does not matter: the labels are sorted before they are compared, and the suite runs in random order.
        $entries = glob("{$directory}/*", GLOB_NOSORT);
        Assert::assertIsArray($entries, "{$directory} cannot be listed");

        $files = [[]];
        foreach ($entries as $entry) {
            $isDirectory = is_dir($entry);
            if ($isDirectory) {
                $files[] = self::files($entry, $suffix);
                continue;
            }

            if (str_ends_with($entry, $suffix)) {
                $files[] = [$entry];
            }
        }

        return array_merge(...$files);
    }

    /**
     * Reads the cases of one golden file.
     *
     * @return list<array<string, mixed>>
     *
     * @throws AssertionFailedError
     * @throws Exception
     * @throws ExpectationFailedException
     */
    private static function read(string $file): array
    {
        $contents = file_get_contents($file);
        Assert::assertIsString($contents);

        try {
            $cases = GoldenType::items(json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR));
        } catch (JsonException $jsonException) {
            Assert::fail("{$file}: {$jsonException->getMessage()}");
        }

        return array_map(GoldenType::record(...), $cases);
    }
}
