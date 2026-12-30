<?php

declare(strict_types=1);

use Aansh\BikramSambat\BikramSambat;

if (! function_exists('bs_date')) {
    /**
     * Convert an AD date to a formatted Bikram Sambat string.
     *
     * @param  mixed  $adDate  Date string, DateTimeInterface, timestamp or [year, month, day] array
     */
    function bs_date(mixed $adDate, ?string $format = null, ?string $locale = null): string
    {
        return (new BikramSambat)->fromAd($adDate)->toBs()->format($format, $locale);
    }
}

if (! function_exists('ad_date')) {
    /**
     * Convert a Bikram Sambat date to a formatted Gregorian string.
     *
     * @param  mixed  $bsDate  Date string or [year, month, day] array
     */
    function ad_date(mixed $bsDate, ?string $format = null, ?string $locale = null): string
    {
        return (new BikramSambat)->fromBs($bsDate)->toAd()->format($format, $locale);
    }
}
