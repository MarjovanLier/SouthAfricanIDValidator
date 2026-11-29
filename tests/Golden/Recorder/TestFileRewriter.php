<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Golden\Recorder;

use MarjovanLier\SouthAfricanIDValidator\Tests\Golden\GoldenFixtures;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use RuntimeException;

use function file_get_contents;
use function str_contains;
use function strlen;
use function substr;

/**
 * Writes a copy of every test file in which each library call goes through GoldenRecorder.
 */
final readonly class TestFileRewriter
{
    /**
     * Rewrites every *Test.php file under tests/, except tests/Golden, to the same relative path under $output.
     *
     * @return int The number of files written.
     *
     * @throws Exception
     * @throws ExpectationFailedException When tests/ cannot be listed.
     * @throws RuntimeException When a file cannot be read, parsed or written.
     */
    public static function rewriteAll(string $root, string $output): int
    {
        $parser = new ParserFactory()->createForHostVersion();
        $printer = new Standard();
        $count = 0;
        foreach (GoldenFixtures::files("{$root}/tests", suffix: 'Test.php') as $file) {
            if (str_contains($file, '/tests/Golden/')) {
                continue;
            }

            $source = file_get_contents($file);
            if ($source === false) {
                throw new RuntimeException("{$file} cannot be read");
            }

            // The name resolver runs first, so the router sees fully qualified class names.
            $traverser = new NodeTraverser(
                new NameResolver(options: ['replaceNodes' => true]),
                new TestStartInserter(),
                new ClassCallRouter(),
                new ReceiverCallRouter(),
            );
            // Collecting the parse errors, rather than letting the parser throw, gives one error type to handle.
            $parseErrors = new Collecting();
            $parsed = $parser->parse($source, $parseErrors);
            $hasErrors = $parseErrors->hasErrors();
            if ($parsed === null || $hasErrors) {
                throw new RuntimeException("{$file} does not parse");
            }

            $statements = $traverser->traverse($parsed);
            GoldenFiles::put($output . substr($file, strlen($root)), $printer->prettyPrintFile($statements));
            $count++;
        }

        return $count;
    }
}
