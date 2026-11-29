<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\Tests\Feature;

use Exception;
use MarjovanLier\SouthAfricanIDValidator\SouthAfricanIDValidator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use ReflectionObject;

use function method_exists;
use function sprintf;
use function strtolower;

/**
 * Tests for compliance with data protection regulations and best practices
 */
final class ComplianceValidationTest extends TestCase
{
    /**
     * Test that validator does not store or leak personal information
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function noDataPersistence(): void
    {
        $testId = '8001015009087';
        // Use a known valid ID instead of generating
        $testId2 = '8501015009086'; // Valid ID for 1985

        // First validation
        $result1 = SouthAfricanIDValidator::luhnIDValidate($testId);

        // Validate different ID
        $result2 = SouthAfricanIDValidator::luhnIDValidate($testId2);

        // Re-validate first ID - should not be cached or stored
        $result3 = SouthAfricanIDValidator::luhnIDValidate($testId);

        $this->assertTrue($result1, 'First ID validation must succeed to verify validator functionality');
        $this->assertTrue($result2, 'Second ID validation must succeed to verify validator handles multiple IDs');
        $this->assertTrue(
            $result3,
            'Re-validation of first ID must succeed, confirming no data persistence between validations',
        );

        // Ensure no static properties exist that could store data, private ones included
        $reflectionClass = new ReflectionObject(new SouthAfricanIDValidator());

        $this->assertSame(
            [],
            $reflectionClass->getStaticProperties(),
            'Validator must have no static properties that could store ID data',
        );
    }

    /**
     * Test GDPR-compliant error messages (no PII in errors)
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function gdprCompliantErrorMessages(): void
    {
        $invalidIds = [
            '8001015009088', // Invalid checksum
            '8013015009087', // Invalid month
            '8001325009087', // Invalid day
            '8001015009387', // Invalid citizenship
        ];

        foreach ($invalidIds as $invalidId) {
            try {
                $result = SouthAfricanIDValidator::luhnIDValidate($invalidId);

                // The validator returns false/null for invalid IDs
                // It should never include the actual ID in any error output
                $this->assertNotEquals(
                    $invalidId,
                    $result,
                    'Validator must not return the ID itself as a result, ensuring no PII leakage',
                );

                // Verify the result is a boolean or null, not the ID itself
                $this->assertContains($result, [true, false, null], 'Result must be bool or null');
            } catch (Exception $e) {
                // If an exception is thrown, ensure it does not contain the ID
                $this->assertStringNotContainsString(
                    $invalidId,
                    $e->getMessage(),
                    'Exception message must not contain the actual ID number to comply with GDPR',
                );
                $this->assertStringNotContainsString(
                    $invalidId,
                    $e->getTraceAsString(),
                    'Exception trace must not contain the actual ID number to prevent PII exposure',
                );
            }
        }
    }

    /**
     * Test data minimization principle
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function dataMinimization(): void
    {
        $validId = '8001015009087';

        // The validator should only process what is necessary
        // It should not extract or expose individual components unnecessarily
        $result = SouthAfricanIDValidator::luhnIDValidate($validId);

        $this->assertTrue($result, 'Validator must only process minimum required data and return boolean result');
    }

    /**
     * Test audit trail requirements
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function auditTrailCompatibility(): void
    {
        // In a real system, validation might need to be auditable
        // The validator itself should not create logs with PII

        $testId = '8001015009087';
        $result = SouthAfricanIDValidator::luhnIDValidate($testId);

        $this->assertTrue($result, 'Valid ID must validate successfully for audit trail compatibility testing');

        // Validator should not have any internal logging mechanism
        // that could accidentally log sensitive data, private methods included
        $reflectionClass = new ReflectionObject(new SouthAfricanIDValidator());
        $methods = $reflectionClass->getMethods();

        $loggingMethods = ['log', 'writeLog', 'audit', 'record', 'trace'];
        foreach ($methods as $method) {
            $methodName = strtolower($method->getName());
            foreach ($loggingMethods as $loggingMethod) {
                $this->assertStringNotContainsString(
                    $loggingMethod,
                    $methodName,
                    'Validator must not contain logging methods that could inadvertently record sensitive data',
                );
            }
        }
    }

    /**
     * Test purpose limitation principle
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function purposeLimitation(): void
    {
        $validId = '8001015009087';

        // The validator should only validate, not extract or derive information
        $result = SouthAfricanIDValidator::luhnIDValidate($validId);

        $this->assertTrue(
            $result,
            'Validator must successfully validate ID whilst adhering to purpose limitation principle',
        );

        // Ensure the validator does not expose methods that could be misused
        $suspiciousMethods = [
            'getBirthDate',
            'getGender',
            'getAge',
            'getCitizenship',
            'getRace',
            'extractPersonalInfo',
            'parseIdNumber',
        ];

        foreach ($suspiciousMethods as $suspiciouMethod) {
            $this->assertFalse(
                method_exists(SouthAfricanIDValidator::class, $suspiciouMethod),
                sprintf(
                    'Validator must not expose data extraction method: %s to ensure purpose limitation',
                    $suspiciouMethod,
                ),
            );
        }
    }

    /**
     * Test anonymization support
     *
     * @throws ExpectationFailedException
     * @throws \PHPUnit\Framework\Exception
     */
    #[Test]
    public function anonymizationSupport(): void
    {
        // Test that partially anonymized IDs are handled appropriately
        $anonymizedPatterns = [
            '800101****087', // Middle masked
            '******5009087', // Start masked
            '800101500****', // End masked
            'XXXXXXXXXXXX7', // All but checksum masked
            '8001015009***', // Checksum masked
        ];

        foreach ($anonymizedPatterns as $anonymizedPattern) {
            $result = SouthAfricanIDValidator::luhnIDValidate($anonymizedPattern);
            $this->assertFalse($result, sprintf(
                'Validator must reject anonymised ID pattern: %s to maintain data integrity',
                $anonymizedPattern,
            ));
        }
    }
}
