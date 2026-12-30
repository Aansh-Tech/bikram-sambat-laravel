<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Casts;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Casts a model attribute stored as a Gregorian date string (Y-m-d) to an AdDate.
 *
 * @implements CastsAttributes<AdDate, AdDate|string|null>
 */
final class AdDateCast implements CastsAttributes, SerializesCastableAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?AdDate
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof AdDate) {
            return $value;
        }

        if (! is_string($value)) {
            throw new InvalidDateException(
                "The [{$key}] attribute must be stored as a Gregorian date string in Y-m-d format.",
                ['attribute' => $key, 'value_type' => get_debug_type($value)],
            );
        }

        return AdDate::fromString($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof AdDate) {
            return (string) $value;
        }

        if (is_string($value)) {
            return (string) AdDate::fromString($value);
        }

        throw new InvalidDateException(
            "The [{$key}] attribute must be a Gregorian date string in Y-m-d format, an AdDate instance, or null.",
            ['attribute' => $key, 'value_type' => get_debug_type($value)],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof AdDate) {
            return (string) $value;
        }

        return is_string($value) ? $value : null;
    }
}
