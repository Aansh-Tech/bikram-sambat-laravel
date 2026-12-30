<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Rules;

use Aansh\BikramSambat\AdDate as AdDateValue;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;

/**
 * Validates a Gregorian (AD) date string (or AdDate instance).
 *
 * min and max are inclusive; after and before are exclusive. Bounds are
 * always written in Y-m-d format.
 */
final class AdDate implements ValidationRule
{
    private readonly ?AdDateValue $minDate;

    private readonly ?AdDateValue $maxDate;

    private readonly ?AdDateValue $afterDate;

    private readonly ?AdDateValue $beforeDate;

    public function __construct(
        ?string $min = null,
        ?string $max = null,
        ?string $before = null,
        ?string $after = null,
        private readonly string $format = 'Y-m-d',
    ) {
        if (trim($format) === '') {
            throw new InvalidArgumentException('The date format must not be empty.');
        }

        $this->minDate = self::parseBound($min, 'min');
        $this->maxDate = self::parseBound($max, 'max');
        $this->afterDate = self::parseBound($after, 'after');
        $this->beforeDate = self::parseBound($before, 'before');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $date = $value instanceof AdDateValue
            ? $value
            : (is_string($value) ? AdDateValue::tryFromString($value, $this->format) : null);

        if (! $date instanceof AdDateValue) {
            $fail("The :attribute must be a valid Gregorian (AD) date in {$this->format} format.");

            return;
        }

        if ($this->minDate !== null && $date->diffInDays($this->minDate) < 0) {
            $fail('The :attribute must be on or after '.(string) $this->minDate.'.');

            return;
        }

        if ($this->maxDate !== null && $date->diffInDays($this->maxDate) > 0) {
            $fail('The :attribute must be on or before '.(string) $this->maxDate.'.');

            return;
        }

        if ($this->afterDate !== null && $date->diffInDays($this->afterDate) <= 0) {
            $fail('The :attribute must be after '.(string) $this->afterDate.'.');

            return;
        }

        if ($this->beforeDate !== null && $date->diffInDays($this->beforeDate) >= 0) {
            $fail('The :attribute must be before '.(string) $this->beforeDate.'.');
        }
    }

    private static function parseBound(?string $value, string $name): ?AdDateValue
    {
        if ($value === null) {
            return null;
        }

        $date = AdDateValue::tryFromString($value);

        if ($date === null) {
            throw new InvalidArgumentException(
                "The [{$name}] bound [{$value}] is not a valid Gregorian (AD) date in Y-m-d format.",
            );
        }

        return $date;
    }
}
