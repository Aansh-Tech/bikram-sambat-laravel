<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use Illuminate\Contracts\Config\Repository;

/**
 * Resolves package defaults both inside and outside a Laravel application.
 *
 * @internal
 */
final class Defaults
{
    public static function format(): string
    {
        $format = self::config('bikram-sambat.format', 'Y-m-d');

        return is_string($format) && $format !== '' ? $format : 'Y-m-d';
    }

    public static function locale(): string
    {
        $locale = self::config('bikram-sambat.locale', 'en');

        return is_string($locale) && $locale !== '' ? $locale : 'en';
    }

    public static function timezone(): string
    {
        $timezone = self::config('bikram-sambat.timezone');

        if (is_string($timezone) && $timezone !== '') {
            return $timezone;
        }

        $applicationTimezone = self::config('app.timezone');

        if (is_string($applicationTimezone) && $applicationTimezone !== '') {
            return $applicationTimezone;
        }

        return date_default_timezone_get();
    }

    private static function config(string $key, mixed $default = null): mixed
    {
        if (! function_exists('app')) {
            return $default;
        }

        $application = app();

        if (! $application->bound('config')) {
            return $default;
        }

        $config = $application->make('config');

        if (! $config instanceof Repository) {
            return $default;
        }

        return $config->get($key, $default);
    }
}
