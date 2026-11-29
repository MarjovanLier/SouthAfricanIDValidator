<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use RuntimeException;

use function array_values;
use function dirname;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function json_last_error_msg;
use function mkdir;

use const JSON_PRESERVE_ZERO_FRACTION;
use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;

/**
 * Writes the files that recording produces: the rewritten tests and the golden files.
 */
final readonly class GoldenFiles
{
    /**
     * Writes one golden file per test class, with its cases in the order the tests ran.
     *
     * Non-ASCII text is written as \uXXXX escapes, so the golden files stay ASCII.
     *
     * @param array<string, array<string, array<string, mixed>>> $cases The cases by golden file path.
     *
     * @throws RuntimeException When a case cannot be encoded or a file cannot be written.
     */
    public static function writeCases(array $cases, string $directory): void
    {
        foreach ($cases as $file => $fileCases) {
            $json = json_encode(
                array_values($fileCases),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION,
            );
            if ($json === false) {
                throw new RuntimeException("{$file}: " . json_last_error_msg());
            }

            self::put("{$directory}/{$file}.json", "{$json}\n");
        }
    }

    /**
     * Writes a file, creating its directory when it does not exist yet.
     *
     * @throws RuntimeException When the directory or the file cannot be written.
     */
    public static function put(string $path, string $contents): void
    {
        $directory = dirname($path);
        $exists = is_dir($directory);
        if (!$exists) {
            $isCreated = mkdir($directory, permissions: 0o777, recursive: true);
            // Another process can create the directory between the check and mkdir().
            $exists = $isCreated || is_dir($directory);
        }

        if (!$exists) {
            throw new RuntimeException("{$directory} cannot be created");
        }

        $written = file_put_contents($path, $contents);
        if ($written === false) {
            throw new RuntimeException("{$path} cannot be written");
        }
    }
}
