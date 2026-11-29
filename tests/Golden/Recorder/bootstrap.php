<?php

declare(strict_types=1);

// PHPUnit bootstrap for the rewritten tests: writes the golden files when the run ends.

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use RuntimeException;

use function dirname;
use function register_shutdown_function;

$root = dirname(__DIR__, levels: 3);

require "{$root}/vendor/autoload.php";

register_shutdown_function(
    /**
     * @throws RuntimeException When a golden file cannot be written.
     */
    static function () use ($root): void {
        GoldenFiles::writeCases(GoldenRecorder::cases(), "{$root}/tests/Golden/fixtures");
    },
);
