<?php

declare(strict_types=1);

// Writes the rewritten copy of the tests to build/golden, for `composer golden:record` to run.

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use Throwable;

use function dirname;
use function file_put_contents;

$root = dirname(__DIR__, levels: 3);

require "{$root}/vendor/autoload.php";

try {
    TestFileRewriter::rewriteAll($root, "{$root}/build/golden");
} catch (Throwable $throwable) {
    // The message goes to standard error and the exit code is not zero, so the composer script stops here.
    file_put_contents('php://stderr', "{$throwable->getMessage()}\n");

    exit(1);
}
