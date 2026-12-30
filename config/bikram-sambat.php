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

    /*
    |--------------------------------------------------------------------------
    | Week start
    |--------------------------------------------------------------------------
    |
    | First weekday used by startOfWeek(), endOfWeek() and calendar grids.
    | 0 = Sunday, 1 = Monday, ... 6 = Saturday.
    |
    */

    'week_start' => env('BIKRAM_SAMBAT_WEEK_START', 0),

    /*
    |--------------------------------------------------------------------------
    | Weekend days
    |--------------------------------------------------------------------------
    |
    | Weekdays treated as weekend by isWeekend() and calendar helpers.
    | Uses the same 0-6 numbering. Nepal's standard weekend is Saturday (6).
    |
    */

    'weekend_days' => [6],

];
