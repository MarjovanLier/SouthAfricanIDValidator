<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Unit;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

/**
 * Records how batchValidate keys its results.
 *
 * The result is keyed by each ID number exactly as given, not by the input keys.
 */
final class BatchValidateKeysTest extends TestCase
{
    /**
     * Tests that input keys are discarded and that PHP stores an all-digit ID number as an int key.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function inputKeysAreReplacedByIdNumbers(): void
    {
        $results = SouthAfricanIDValidator::batchValidate(['first' => '8001015009087', 'second' => '8001015009088']);

        $this->assertSame([8_001_015_009_087 => true, 8_001_015_009_088 => false], $results);
    }

    /**
     * Tests that the same ID in two formats gives two entries, because the key is the raw input.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function formattedDuplicatesGiveSeparateEntries(): void
    {
        $results = SouthAfricanIDValidator::batchValidate(['8001015009087', '800101 5009 087']);

        $this->assertSame([8_001_015_009_087 => true, '800101 5009 087' => true], $results);
    }

    /**
     * Tests that a valid ID given as an int is skipped, because only strings are validated.
     *
     * @throws ExpectationFailedException
     */
    #[Test]
    public function validIdAsIntIsSkipped(): void
    {
        $results = SouthAfricanIDValidator::batchValidate([8_001_015_009_087, '8001015009095']);

        $this->assertSame([8_001_015_009_095 => true], $results);
    }
}
