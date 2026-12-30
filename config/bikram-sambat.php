<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default output format
    |--------------------------------------------------------------------------
    |
    | Used whenever a conversion or formatting call does not pass an explicit
    | format. The tokens are documented in the package README and mirror the
    | familiar PHP date() letters for the supported date-only subset.
    |
    */

    'format' => env('BIKRAM_SAMBAT_FORMAT', 'Y-m-d'),

    /*
    |--------------------------------------------------------------------------
    | Default output locale
    |--------------------------------------------------------------------------
    |
    | "en" renders Latin month and weekday names with ASCII digits.
    | "ne" renders Nepali month and weekday names with Devanagari digits.
    |
    */

    'locale' => env('BIKRAM_SAMBAT_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Default timezone
    |--------------------------------------------------------------------------
    |
    | Applied when a Unix timestamp or "today" is resolved. When null, the
    | package falls back to config('app.timezone').
    |
    */

    'timezone' => env('BIKRAM_SAMBAT_TIMEZONE'),

];
