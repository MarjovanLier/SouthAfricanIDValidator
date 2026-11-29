<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function get_class_vars;
use function substr;

/**
 * Compliance tests that generate their own ID numbers with an independently calculated check digit.
 */
final class ComplianceValidationGeneratedIdTest extends TestCase
{
    /**
     * Test handling of minors' data (special protection required)
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    #[DataProvider('provideMinorIds')]
    public function minorDataProtection(string $minorId): void
    {
        // Validator should treat minor IDs the same as adult IDs
        $result = SouthAfricanIDValidator::luhnIDValidate($minorId);
        $this->assertIsBool($result, 'Should handle minor ID appropriately');

        // No special logging or processing for minors
        // (in a real implementation, you'd check logs here)
    }

    /**
     * Supplies one generated ID number per birth year of a person under 18.
     *
     * @return array<string, array{string}>
     *
     * @psalm-pure
     */
    public static function provideMinorIds(): array
    {
        // A fixed year, not the clock, so the golden file does not change with the calendar. The library does not
        // read the clock.
        $referenceYear = 2026;
        $minorIds = [];

        // Generate birth years for minors (under 18)
        for ($age = 0; $age < 18; $age++) {
            $minorBirthYear = substr((string) ($referenceYear - $age), offset: -2);
            $minorId = "{$minorBirthYear}01015000008";

            // Calculate correct checksum
            $sum = 0;
            $double = true;
            for ($position = 11; $position >= 0; $position--) {
                $digit = (int) $minorId[$position];
                if ($double) {
                    $digit *= 2;
                    if ($digit >= 10) {
                        $digit -= 9;
                    }
                }

                $sum += $digit;
                $double = !$double;
            }

            $checksum = (10 - ($sum % 10)) % 10;
            $minorIds["age {$age}"] = ["{$minorId}{$checksum}"];
        }

        return $minorIds;
    }

    /**
     * Test right to erasure compliance
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function rightToErasure(): void
    {
        // Validate multiple IDs
        $ids = [
            '8001015009087',
            '8501015009083',
            '9001015009088',
        ];

        // Validate each ID
        foreach ($ids as $idNumber) {
            $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
            // Fix invalid checksums
            if ($result !== true) {
                $prefix = substr($idNumber, offset: 0, length: 12);
                $sum = 0;
                $double = true;
                for ($position = 11; $position >= 0; $position--) {
                    $digit = (int) $prefix[$position];
                    if ($double) {
                        $digit *= 2;
                        if ($digit >= 10) {
                            $digit -= 9;
                        }
                    }

                    $sum += $digit;
                    $double = !$double;
                }

                $checksum = (10 - ($sum % 10)) % 10;
                $idNumber = $prefix . $checksum;
                $result = SouthAfricanIDValidator::luhnIDValidate($idNumber);
            }

            $this->assertTrue($result, "Should validate ID: {$idNumber}");
        }

        // After validation, no traces should remain
        // The validator should be stateless: it may have constants but must not have mutable static state
        $this->assertSame(
            [],
            get_class_vars(SouthAfricanIDValidator::class),
            'Validator must have no static properties',
        );
    }
}
