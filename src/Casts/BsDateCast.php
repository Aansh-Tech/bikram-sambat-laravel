<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Casts;

use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Casts a model attribute stored as a BS date string (Y-m-d) to a BsDate.
 *
 * @implements CastsAttributes<BsDate, BsDate|string|null>
 */
final class BsDateCast implements CastsAttributes, SerializesCastableAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?BsDate
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof BsDate) {
            return $value;
        }

        if (! is_string($value)) {
            throw new InvalidDateException(
                "The [{$key}] attribute must be stored as a Bikram Sambat date string in Y-m-d format.",
                ['attribute' => $key, 'value_type' => get_debug_type($value)],
            );
        }

        return BsDate::fromString($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof BsDate) {
            return (string) $value;
        }

        if (is_string($value)) {
            return (string) BsDate::fromString($value);
        }

        throw new InvalidDateException(
            "The [{$key}] attribute must be a Bikram Sambat date string in Y-m-d format, a BsDate instance, or null.",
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

        if ($value instanceof BsDate) {
            return (string) $value;
        }

        return is_string($value) ? $value : null;
    }
}
