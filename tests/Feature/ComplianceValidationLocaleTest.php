<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

use function setlocale;
use function sprintf;

use const LC_ALL;

/**
 * Compliance tests that check the validator behaves the same in every locale.
 */
final class ComplianceValidationLocaleTest extends TestCase
{
    /**
     * Test cross-border data transfer compliance
     *
     * @throws ExpectationFailedException
     * @throws Exception
     */
    #[Test]
    public function crossBorderCompliance(): void
    {
        // The validator should work consistently regardless of locale
        // This ensures it can be used in international contexts

        $validId = '8001015009087';

        $locales = ['en_US', 'en_GB', 'af_ZA', 'zu_ZA', 'fr_FR', 'de_DE'];
        // A locale of '0' only reads the current setting.
        $originalLocale = setlocale(LC_ALL, '0');

        // Baseline under the current locale, so the test still asserts on a system without the locales below.
        $this->assertTrue(
            SouthAfricanIDValidator::luhnIDValidate($validId),
            'Validator must accept a valid ID under the current locale',
        );

        foreach ($locales as $locale) {
            $appliedLocale = setlocale(LC_ALL, $locale);

            if ($appliedLocale === false) {
                continue;
            }

            $result = SouthAfricanIDValidator::luhnIDValidate($validId);
            $this->assertTrue($result, sprintf(
                'Validator must function consistently in locale: %s to ensure cross-border compliance',
                $locale,
            ));
        }

        // Restore original locale
        if ($originalLocale !== false) {
            setlocale(LC_ALL, $originalLocale);
        }
    }
}
