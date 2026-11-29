<?php

declare(strict_types=1);

namespace MarjovanLier\SouthAfricanIDValidator\DTO;

use BadMethodCallException;
use InvalidArgumentException;
use MarjovanLier\SouthAfricanIDValidator\Contract\CitizenshipInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\DateComponentsInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\GenderInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\RaceIndicatorInterface;
use MarjovanLier\SouthAfricanIDValidator\Contract\ValidationResultInterface;
use MarjovanLier\SouthAfricanIDValidator\Enum\Citizenship;
use MarjovanLier\SouthAfricanIDValidator\Enum\Gender;
use MarjovanLier\SouthAfricanIDValidator\Internal\ValueDescriber;
use Override;

use function in_array;

/**
 * Represents the complete validation result for a South African ID number.
 *
 * This DTO implements ArrayAccess for backwards compatibility with existing
 * code that accesses results using array syntax (e.g., $result['valid']).
 */
final readonly class IDValidationResult implements ValidationResultInterface
{
    /**
     * Whether this is a legacy format ID (race indicator 0-7).
     */
    public bool $isLegacy;

    /**
     * Creates a new IDValidationResult instance.
     *
     * @param bool                         $valid          Whether the ID number is valid.
     * @param DateComponentsInterface|null $dateComponents The date components, or null if invalid.
     * @param GenderInterface|null         $gender         The gender, or null if invalid.
     * @param CitizenshipInterface|null    $citizenship    The citizenship status, or null if invalid.
     * @param RaceIndicatorInterface|null  $raceIndicator  The race indicator, or null if invalid.
     *
     * @psalm-capabilities read-props
     *
     * @phpstan-pure
     */
    public function __construct(
        public bool $valid,
        public ?DateComponentsInterface $dateComponents,
        public ?GenderInterface $gender,
        public ?CitizenshipInterface $citizenship,
        public ?RaceIndicatorInterface $raceIndicator,
    ) {
        // Derived, so it cannot disagree with the race indicator.
        $this->isLegacy = $raceIndicator !== null && $raceIndicator->isLegacy();
    }

    /**
     * Creates an invalid result with all null values.
     *
     * @psalm-pure
     */
    public static function invalid(): self
    {
        return new self(valid: false, dateComponents: null, gender: null, citizenship: null, raceIndicator: null);
    }

    /**
     * Converts the result to an associative array (legacy format).
     *
     * This method returns the same structure as the original extractInfo()
     * method for full backwards compatibility.
     *
     * @return array<string, bool|array<string, string>|string|null>
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function toArray(): array
    {
        return [
            'valid' => $this->valid,
            'date_components' => $this->dateComponents?->toArray(),
            'gender' => $this->gender?->value,
            'citizenship' => $this->citizenship?->value,
            'is_legacy' => $this->isLegacy,
            'race_indicator' => $this->raceIndicator?->value,
        ];
    }

    /**
     * Checks if the result represents a valid South African citizen.
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function isSouthAfricanCitizen(): bool
    {
        return $this->valid && $this->citizenship === Citizenship::SouthAfricanCitizen;
    }

    /**
     * Checks if the result represents a valid male.
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function isMale(): bool
    {
        return $this->valid && $this->gender === Gender::Male;
    }

    /**
     * Checks if the result represents a valid female.
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function isFemale(): bool
    {
        return $this->valid && $this->gender === Gender::Female;
    }

    /**
     * Checks if an offset exists.
     *
     * @param mixed $offset The offset to check.
     *
     * @psalm-pure
     */
    #[Override]
    public function offsetExists(mixed $offset): bool
    {
        return in_array(
            $offset,
            [
                'valid',
                'date_components',
                'gender',
                'citizenship',
                'is_legacy',
                'race_indicator',
            ],
            strict: true,
        );
    }

    /**
     * Returns values in legacy array format for backwards compatibility.
     *
     * @param mixed $offset The offset to retrieve.
     *
     * @return bool|array{year: string, month: string, day: string}|string|null
     *
     * @throws InvalidArgumentException If the offset is invalid.
     *
     * @psalm-capabilities read-props
     */
    #[Override]
    public function offsetGet(mixed $offset): bool|array|string|null
    {
        return match ($offset) {
            'valid' => $this->valid,
            'date_components' => $this->dateComponents?->toArray(),
            'gender' => $this->gender?->value,
            'citizenship' => $this->citizenship?->value,
            'is_legacy' => $this->isLegacy,
            'race_indicator' => $this->raceIndicator?->value,
            default => throw new InvalidArgumentException(
                'Invalid offset "' . ValueDescriber::describe($offset) . '".',
            ),
        };
    }

    /**
     * Prevents setting values (immutable).
     *
     * @param mixed $offset The offset.
     * @param mixed $value  The value.
     *
     * @return never
     *
     * @throws BadMethodCallException Always, as IDValidationResult is immutable.
     *
     * @psalm-pure
     */
    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new BadMethodCallException(
            'Cannot set "'
            . ValueDescriber::describe($offset)
            . '" to "'
            . ValueDescriber::describe($value)
            . '": IDValidationResult is immutable.',
        );
    }

    /**
     * Prevents unsetting values (immutable).
     *
     * @param mixed $offset The offset.
     *
     * @return never
     *
     * @throws BadMethodCallException Always, as IDValidationResult is immutable.
     *
     * @psalm-pure
     */
    #[Override]
    public function offsetUnset(mixed $offset): void
    {
        throw new BadMethodCallException(
            'Cannot unset "' . ValueDescriber::describe($offset) . '": IDValidationResult is immutable.',
        );
    }
}
