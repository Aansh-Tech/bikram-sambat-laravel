# Bikram Sambat for Laravel

[![Tests](https://github.com/Aansh-Tech/bikram-sambat-laravel/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Aansh-Tech/bikram-sambat-laravel/actions/workflows/ci.yml)
[![Latest release](https://img.shields.io/github/v/release/Aansh-Tech/bikram-sambat-laravel?sort=semver)](https://github.com/Aansh-Tech/bikram-sambat-laravel/releases)
[![License: GPL-3.0-only](https://img.shields.io/badge/license-GPL--3.0--only-blue.svg)](LICENSE)

A Laravel package for working with **Bikram Sambat (BS, नेपाली पात्रो)** and **Gregorian (AD)** dates side by side.

It gives you immutable `AdDate` and `BsDate` objects, a fast table-driven converter, localized formatting in English and Nepali, Laravel validation rules, Eloquent casts and query scopes, week/fiscal-year helpers, `diffForHumans()` and Carbon interop, calendar month grids, Blade directives, two global helpers, and Artisan commands for single dates, today, date ranges, and calendar months.

## Why this package

- **Fast, deterministic conversion.** Month starts are precomputed once and found with binary search, so converting a date never walks day by day. Gregorian arithmetic uses integer day numbers and does not depend on the server timezone.
- **One consistent range.** BS years 2000 through 2099 are supported in both directions, including the full first and last years of that table. There is no separate, mismatched AD cutoff.
- **Immutable value objects.** `AdDate` and `BsDate` validate themselves on construction. Adding days returns a new instance; nothing mutates underneath you.
- **Strict parsing without guesswork.** Numeric strings are parsed with the format you pass, never silently treated as Unix timestamps. Timestamps are accepted only as integers or through `fromTimestamp()`.
- **Two locales, done properly.** English (`en`) and Nepali (`ne`) month names, weekday names, and Devanagari digits, including the `ne` locale for Gregorian dates.
- **Blade directives that handle commas.** `@bsDate($date, 'l, j F Y', 'ne')` works because the argument list is forwarded intact instead of being split on commas.
- **Laravel-native validation and persistence.** `Rules\BsDate` and `Rules\AdDate` plug into `Validator` and form requests. `BsDateCast`, `AdDateCast`, and the `HasBikramSambatDates` model trait make BS columns first-class Eloquent attributes.
- **Fiscal-year aware.** Nepal's Shrawan-to-Asar fiscal year, quarters, and month/week boundaries are built into `BsDate`.
- **Ready-made calendar UI data.** `BsMonth` and `BikramSambat::monthGrid()` produce padded or filled week grids with localized headers, and `bikram-sambat:calendar` renders them from the CLI.
- **Clear failures.** Invalid dates, formats, locales, and out-of-range values throw specific exceptions carrying structured context.

## Requirements

| Component | Version |
| --- | --- |
| PHP | 8.3 or newer |
| Laravel | 12 or 13 (via `illuminate/*` components) |
| Carbon | 3.x |

## Installation

```bash
composer require aansh/bikram-sambat-laravel
```

The service provider, the `BikramSambat` facade alias, the `bs_date()` / `ad_date()` helpers, and the Artisan commands are discovered automatically.

Publish the configuration file if you want to change package defaults:

```bash
php artisan vendor:publish --tag=bikram-sambat-config
```

## Configuration

`config/bikram-sambat.php` contains five settings:

```php
return [
    'format' => env('BIKRAM_SAMBAT_FORMAT', 'Y-m-d'),
    'locale' => env('BIKRAM_SAMBAT_LOCALE', 'en'),
    'timezone' => env('BIKRAM_SAMBAT_TIMEZONE'), // null falls back to config('app.timezone')
    'week_start' => env('BIKRAM_SAMBAT_WEEK_START', 0), // 0 = Sunday ... 6 = Saturday
    'weekend_days' => [6], // Saturday
];
```

| Key | Used by | Notes |
| --- | --- | --- |
| `format` | `format()`, helpers, Blade directives, Artisan commands | Any supported output format string. |
| `locale` | `format()`, helpers, Blade directives, Artisan commands, calendar grids | `en` or `ne`. |
| `timezone` | `today()`, `fromTimestamp()`, `toDateTimeImmutable()`, `toCarbon()` | An IANA timezone such as `Asia/Kathmandu`. When `null`, `app.timezone` is used. |
| `week_start` | `startOfWeek()`, `endOfWeek()`, month grids, `bikram-sambat:calendar` | `0` (Sunday) through `6` (Saturday). Invalid values fall back to `0`. |
| `weekend_days` | `isWeekend()` | List of weekday numbers. Invalid entries are ignored; an explicit empty array means no weekend days. |

Every call that accepts a format or locale can override the configured default explicitly.

## Quick start

```php
use Aansh\BikramSambat\Facades\BikramSambat;

$bs = BikramSambat::fromAd('1996-04-22')->toBs();

(string) $bs;                                    // "2053-01-10"
$bs->format('l, j F Y', 'en');                   // "Monday, 10 Baisakh 2053"
$bs->format('l, j F Y', 'ne');                   // "सोमबार, १० बैशाख २०५३"

$ad = BikramSambat::fromBs('2080-01-01')->toAd();

(string) $ad;                                    // "2023-04-14"
$ad->format('l, jS F Y', 'en');                  // "Friday, 14th April 2023"
$ad->format('l, j F Y', 'ne');                   // "शुक्रबार, १४ अप्रिल २०२३"

BikramSambat::fromAd('2024-06-14')->toBs();      // BsDate 2081-02-32
BikramSambat::today('Asia/Kathmandu')->toBs();   // today's date in Nepal
```

`fromAd()` returns an `AdDate`; call `toBs()` to convert. `fromBs()` returns a `BsDate`; call `toAd()` to convert. Both value objects implement `Stringable`, so `(string)` gives the ISO `YYYY-MM-DD` form in that calendar.

You can also instantiate the entry point directly, which is useful outside a Laravel container:

```php
use Aansh\BikramSambat\BikramSambat;

$calendar = new BikramSambat;
$bs = $calendar->fromAd('1996-04-22')->toBs();
```

## Reading input dates

### `fromAd()`

```php
public function fromAd(mixed $value, string $format = 'Y-m-d', ?string $timezone = null): AdDate
```

| Input | Example | Behaviour |
| --- | --- | --- |
| String | `'1996-04-22'`, `'22/04/1996'` | Parsed with `$format` (default `Y-m-d`). |
| `DateTimeInterface` | `new DateTimeImmutable('1996-04-22')`, `now()` | Uses the object's `Y`, `m`, `d` fields as-is. |
| Integer | `829630800` | Treated as a Unix timestamp in `$timezone`, or the configured timezone when omitted. |
| Array | `['year' => 1996, 'month' => 4, 'day' => 22]` | Values may be integers or integer strings. |
| `AdDate` | `$ad` | Returned unchanged. |

Numeric strings such as `'829630800'` are **not** treated as timestamps; they must match the supplied format. This avoids accidental conversions when a date format is misconfigured.

### `fromBs()`

```php
public function fromBs(mixed $value, string $format = 'Y-m-d'): BsDate
```

| Input | Example | Behaviour |
| --- | --- | --- |
| String | `'2080-01-01'`, `'01/01/2080'` | Parsed with `$format`. |
| Array | `['year' => 2080, 'month' => 1, 'day' => 1]` | Values may be integers or integer strings. |
| `BsDate` | `$bs` | Returned unchanged. |

Timestamps, `DateTimeInterface` objects, and `AdDate` instances are rejected by `fromBs()` because they describe Gregorian instants rather than Bikram Sambat dates.

### Input format tokens

Parsing is intentionally a small, explicit subset of the output tokens:

| Token | Field | Accepted width |
| --- | --- | --- |
| `Y` | Year | Exactly 4 digits |
| `m` | Month | Exactly 2 digits, zero-padded |
| `n` | Month | 1 or 2 digits |
| `d` | Day | Exactly 2 digits, zero-padded |
| `j` | Day | 1 or 2 digits |

Escape literal letters with a backslash. A format must contain one year token, one month token (`m` or `n`), and one day token (`d` or `j`); repeating a field is an error.

```php
BikramSambat::fromAd('22.4.1996', 'j.n.Y')->toBs();        // 2053-01-10
BikramSambat::fromAd('19960422', 'Ymd')->toBs();           // 2053-01-10
BikramSambat::fromAd('22/04/1996 AD', 'd/m/Y \A\D')->toBs(); // 2053-01-10
BikramSambat::fromBs('20800101', 'Ymd')->toAd();           // 2023-04-14
BikramSambat::fromBs('1.1.2080', 'j.n.Y')->toAd();         // 2023-04-14
```

Parsing validates the calendar too, so `2023-02-29` and `2081-02-33` are rejected even though they match `Y-m-d`.

### Today and timestamps

```php
BikramSambat::today();                          // AdDate in the configured timezone
BikramSambat::today('Asia/Kathmandu');          // AdDate in an explicit timezone
BikramSambat::todayBs('Asia/Kathmandu');        // BsDate directly
BikramSambat::fromTimestamp(829630800, 'UTC');  // AdDate
AdDate::fromTimestamp(829630800, 'Asia/Kathmandu');
```

## Working with value objects

### `AdDate`

```php
$date = new AdDate(1996, 4, 22);
```

| Method | Result |
| --- | --- |
| `toBs()` | `BsDate(2053, 1, 10)` |
| `format(?string $format = null, ?string $locale = null)` | Formatted string using configured defaults when arguments are omitted |
| `diffForHumans(AdDate\|BsDate\|null $other = null, ?string $locale = null)` | Whole-day human difference, e.g. `"2 days ago"` or `"२ दिन पछि"`; `null` compares with today |
| `addDays(int $days)` / `subDays(int $days)` | New `AdDate`; throws if it leaves the supported range |
| `diffInDays(AdDate $other)` | Whole days from `$other` to this date; negative when this date is earlier |
| `dayOfWeek()` | `0` (Sunday) through `6` (Saturday) |
| `dayOfYear()` | 1-based day of the Gregorian year |
| `daysInMonth()` / `daysInYear()` | Gregorian month and year lengths |
| `startOfWeek(?int $weekStartsOn = null)` / `endOfWeek(...)` | Week boundaries using an explicit or configured week start |
| `isWeekend(?array $weekendDays = null)` | Whether the weekday is in the configured or explicit weekend list |
| `startOfMonth()` / `endOfMonth()` | First and last day of the Gregorian month |
| `startOfYear()` / `endOfYear()` | First and last day of the Gregorian year |
| `toArray()` / `jsonSerialize()` | Localized and numeric details (see below) |
| `toDateTimeImmutable(?string $timezone = null)` | Midnight on that date in the requested/configured timezone |
| `toTimestamp(?string $timezone = null)` | Unix timestamp for that midnight |
| `toCarbon(?string $timezone = null)` / `toCarbonImmutable(...)` | Carbon or CarbonImmutable at midnight in the requested/configured timezone |
| `AdDate::fromString($value, $format = 'Y-m-d')` | New `AdDate`; throws on invalid input |
| `AdDate::tryFromString($value, $format = 'Y-m-d')` | `AdDate` or `null` |
| `AdDate::fromCarbon($date)` / `fromDateTime($date)` | Build from any `DateTimeInterface` |
| `AdDate::fromTimestamp($timestamp, ?string $timezone = null)` | Build from a Unix timestamp |

### `BsDate`

```php
$date = new BsDate(2081, 2, 32);
```

| Method | Result |
| --- | --- |
| `toAd()` | `AdDate(2024, 6, 14)` |
| `format(?string $format = null, ?string $locale = null)` | Formatted string using configured defaults when arguments are omitted |
| `diffForHumans(BsDate\|AdDate\|null $other = null, ?string $locale = null)` | Whole-day human difference, e.g. `"2 days ago"` or `"२ दिन पछि"`; `null` compares with today |
| `addDays(int $days)` / `subDays(int $days)` | New `BsDate`; throws if it leaves the supported range |
| `diffInDays(BsDate $other)` | Whole days from `$other` to this date; negative when this date is earlier |
| `dayOfWeek()` | `0` (Sunday) through `6` (Saturday) |
| `dayOfYear()` | 1-based day of the Bikram Sambat year |
| `daysInMonth()` / `daysInYear()` | Length of this BS month and year (years may have 364–366 days) |
| `startOfWeek(?int $weekStartsOn = null)` / `endOfWeek(...)` | Week boundaries using an explicit or configured week start |
| `isWeekend(?array $weekendDays = null)` | Whether the weekday is in the configured or explicit weekend list |
| `startOfMonth()` / `endOfMonth()` | First and last day of the BS month |
| `startOfYear()` / `endOfYear()` | First and last day of the BS year |
| `fiscalYearStartYear()` / `fiscalYear()` / `fiscalQuarter()` | Fiscal year start year, label such as `"2082/83"`, and quarter `1–4` |
| `startOfFiscalYear()` / `endOfFiscalYear()` | Shrawan 1 and the last day of Asar |
| `isInFiscalYear(string $fiscalYear)` | Compare against labels such as `"2082/83"` or `"2082/2083"` |
| `toCarbon(?string $timezone = null)` / `toCarbonImmutable(...)` | Carbon or CarbonImmutable at midnight in the requested/configured timezone |
| `toArray()` / `jsonSerialize()` | Localized and numeric details (see below) |
| `BsDate::fromString($value, $format = 'Y-m-d')` | New `BsDate`; throws on invalid input |
| `BsDate::tryFromString($value, $format = 'Y-m-d')` | `BsDate` or `null` |
| `BsDate::fromCarbon($date)` | Build from any `DateTimeInterface` (Carbon, CarbonImmutable, DateTimeImmutable) |

Constructors validate immediately:

```php
new BsDate(2081, 1, 32);   // InvalidDateException: month 01 of 2081 has 31 days
new BsDate(1999, 1, 1);    // InvalidDateException: BS year 1999 is outside 2000-2099
new AdDate(2023, 2, 29);   // InvalidDateException: not a valid AD date
new AdDate(1900, 1, 1);    // InvalidDateException: outside 1943-04-14 to 2043-04-13
```

### Date arithmetic

```php
$newYear = new BsDate(2081, 1, 1);

$newYear->subDays(1);                              // BsDate 2080-12-30
$newYear->addDays(31);                             // BsDate 2081-02-01
(new BsDate(2081, 2, 32))->addDays(1);             // BsDate 2081-03-01
(new AdDate(2024, 2, 28))->addDays(1);             // AdDate 2024-02-29

$newYear->diffInDays(new BsDate(2080, 1, 1));      // 365
new AdDate(2024, 1, 1)->diffInDays(new AdDate(2023, 12, 31)); // 1
```

### Human differences and Carbon

`diffForHumans()` compares two calendar dates in whole days. Because these objects are date-only, differences are never rounded into weeks, months, or years.

```php
$past = new BsDate(2082, 1, 10);
$future = new BsDate(2082, 1, 12);

$past->diffForHumans($future, 'en');    // "2 days ago"
$future->diffForHumans($past, 'en');    // "2 days from now"
$past->diffForHumans($future, 'ne');    // "२ दिन अघि"
$future->diffForHumans($past, 'ne');    // "२ दिन पछि"
$past->diffForHumans($past, 'en');      // "just now" / "भर्खरै"

// Cross-calendar comparison works in either direction.
$past->diffForHumans(new AdDate(2025, 4, 25), 'en');   // "2 days ago"
(new AdDate(2025, 4, 25))->diffForHumans($past, 'en'); // "2 days from now"

// Omit the comparison date to compare against today in the configured timezone.
$past->diffForHumans(locale: 'ne');     // e.g. "१२ दिन अघि"
```

`AdDate` has the same `diffForHumans()` method. The locale comes from the argument, or from `config('bikram-sambat.locale')` when omitted.

Carbon conversion is available on both value objects:

```php
$bs = new BsDate(2082, 1, 15);

$bs->toCarbon('Asia/Kathmandu');              // Carbon at 2025-04-28 00:00:00 +05:45
$bs->toCarbonImmutable('Asia/Kathmandu');     // CarbonImmutable at the same instant
$bs->toCarbon()->format('Y-m-d H:i:s P');     // uses the configured/application timezone

(new AdDate(2025, 4, 28))->toCarbon('Asia/Kathmandu');
(new AdDate(2025, 4, 28))->toCarbonImmutable();

BsDate::fromCarbon(Carbon::create(2025, 4, 28, 15, 30, 'UTC')); // BsDate 2082-01-15
AdDate::fromCarbon($carbon);                                     // AdDate 2025-04-28
```

### Weeks, months, years, and fiscal years

`BsDate` and `AdDate` share week, month, and year boundary helpers:

```php
$date = new BsDate(2082, 1, 15);        // Monday, Baisakh 15, 2082

$date->startOfWeek();                   // 2082-01-14 (Sunday, configured week start)
$date->endOfWeek();                     // 2082-01-20 (Saturday)
$date->startOfWeek(1);                  // 2082-01-15 (Monday)
$date->endOfWeek(1);                    // 2082-01-21 (Sunday)
$date->isWeekend();                     // false (Saturday is the default weekend)

(new BsDate(2082, 1, 20))->isWeekend(); // true
$date->isWeekend([5, 6]);               // explicit Friday/Saturday weekend -> false for Monday

$date->startOfMonth();                  // 2082-01-01
$date->endOfMonth();                    // 2082-01-31
$date->startOfYear();                   // 2082-01-01
$date->endOfYear();                     // 2082-12-30

$ad = new AdDate(2025, 4, 28);
$ad->startOfWeek();                     // 2025-04-27
$ad->endOfMonth();                      // 2025-04-30
$ad->endOfYear();                       // 2025-12-31
```

Week boundaries use `week_start` from configuration by default (`0` Sunday through `6` Saturday). `isWeekend()` uses `weekend_days`, which defaults to `[6]` (Saturday):

```php
config()->set('bikram-sambat.week_start', 1);       // Monday
config()->set('bikram-sambat.weekend_days', [5, 6]); // Friday and Saturday
```

Fiscal-year helpers are specific to `BsDate`. Nepal's fiscal year starts on **Shrawan 1** (BS month 4) and ends on the last day of **Asar** (BS month 3 of the next year). Baisakh through Asar therefore belong to the fiscal year that started in the previous BS year.

```php
$date = new BsDate(2082, 1, 15);        // Baisakh 15, 2082

$date->fiscalYearStartYear();           // 2081
$date->fiscalYear();                    // "2081/82"
$date->fiscalQuarter();                 // 4
$date->startOfFiscalYear();             // 2081-04-01 (Shrawan 1, 2081)
$date->endOfFiscalYear();               // 2082-03-32 (last day of Asar, 2082)
$date->isInFiscalYear('2081/82');       // true
$date->isInFiscalYear('2081/2082');     // true (four-digit end year accepted)

$next = new BsDate(2082, 4, 1);         // Shrawan 1, 2082
$next->fiscalYear();                    // "2082/83"
$next->fiscalQuarter();                 // 1
$next->startOfFiscalYear();             // 2082-04-01
$next->endOfFiscalYear();               // 2083-03-32
```

| Fiscal quarter | BS months |
| --- | --- |
| Q1 | Shrawan, Bhadra, Ashwin (4–6) |
| Q2 | Kartik, Mangsir, Poush (7–9) |
| Q3 | Magh, Falgun, Chaitra (10–12) |
| Q4 | Baisakh, Jestha, Asar (1–3) |

`fiscalYear()` always works for a valid `BsDate`. Boundary dates can fall outside the stored table, in which case the boundary methods throw `InvalidDateException` as usual: `startOfFiscalYear()` is unavailable for dates in Baisakh–Asar 2000 (fiscal year `1999/00` began before the table), and `endOfFiscalYear()` is unavailable for fiscal year `2099/00` because it would end in BS year 2100. Invalid fiscal-year labels passed to `isInFiscalYear()` throw `InvalidFormatException`.

### Arrays and JSON

```php
$array = BikramSambat::fromAd('1996-04-22')->toBs()->toArray();
```

```php
[
    'calendar' => 'bs',
    'year' => 2053,
    'month' => 1,
    'day' => 10,
    'iso' => '2053-01-10',
    'year_ne' => '२०५३',
    'month_ne' => '०१',
    'day_ne' => '१०',
    'month_name' => 'Baisakh',
    'month_name_ne' => 'बैशाख',
    'weekday' => 'Monday',
    'weekday_ne' => 'सोमबार',
    'day_of_week' => 1,
    'day_of_year' => 10,
    'days_in_month' => 31,
    'days_in_year' => 365,
]
```

`AdDate::toArray()` returns the same keys with `'calendar' => 'ad'` and Gregorian month names. `json_encode($date)` produces the same data because both value objects implement `JsonSerializable`.

## Formatting

```php
$bs->format('l, j F Y', 'en');   // Monday, 10 Baisakh 2053
$bs->format('l, j F Y', 'ne');   // सोमबार, १० बैशाख २०५३
$ad->format('l, jS F Y', 'en');  // Friday, 14th April 2023
$ad->format('Y/m/d', 'ne');      // २०२३/०४/१४
```

### Output tokens

| Token | Description | Example (`2053-01-10`, Monday) |
| --- | --- | --- |
| `Y` | Four-digit year | `2053` |
| `y` | Last two digits of the year | `53` |
| `F` | Full month name | `Baisakh` |
| `M` | Short month name | `Bai` |
| `m` | Two-digit month | `01` |
| `n` | Month without leading zero | `1` |
| `d` | Two-digit day | `10` |
| `j` | Day without leading zero | `10` |
| `l` | Full weekday name | `Monday` |
| `D` | Short weekday name | `Mon` |
| `S` | English ordinal suffix (`st`, `nd`, `rd`, `th`); empty in `ne` | `th` |
| `N` | ISO weekday number, `1` (Monday) to `7` (Sunday) | `1` |
| `w` | Weekday number, `0` (Sunday) to `6` (Saturday) | `1` |
| `z` | Zero-based day of the year | `9` |
| `t` | Number of days in the month | `31` |

Notes:

- In the `ne` locale, every numeric token is rendered with Devanagari digits: `Y-m-d` becomes `२०५३-०१-१०`.
- Nepali month names use the familiar calendar forms: बैशाख, जेठ, असार, साउन, भदौ, असोज, कार्तिक, मंसिर, पुष, माघ, फागुन, चैत.
- Nepali weekday names are आइतबार, सोमबार, मंगलबार, बुधबार, बिहिबार, शुक्रबार, शनिबार. Short forms are आइत, सोम, मंगल, बुध, बिहि, शुक्र, शनि.
- Escape any token with a backslash: `\Y` outputs a literal `Y`. `\\` outputs one backslash.
- Characters that are not tokens are copied as-is, which makes separators such as `/`, `.`, `,`, and `|` safe to use. Time tokens are not supported because these objects represent dates, not times.
- Locale names are case-insensitive and trimmed. Anything other than `en` or `ne` throws `InvalidLocaleException`.

## Validation

Use the boolean validators when you do not want exceptions during form or request validation:

```php
BikramSambat::isValidAd(2024, 2, 29);   // true
BikramSambat::isValidAd(2023, 2, 29);   // false
BikramSambat::isValidBs(2081, 2, 32);   // true
BikramSambat::isValidBs(2081, 1, 32);   // false

BikramSambat::daysInBsMonth(2081, 2);   // 32
BikramSambat::daysInBsYear(2081);       // 366
```

For date strings, use the `tryFromString()` factories on `AdDate` and `BsDate`. They return `null` for invalid dates, invalid formats, and format mismatches instead of throwing.

### Validation rules

`Rules\BsDate` and `Rules\AdDate` are native Laravel `ValidationRule` objects for `Validator`, `FormRequest`, and any other Laravel validation entry point:

```php
use Aansh\BikramSambat\Rules\AdDate as AdDateRule;
use Aansh\BikramSambat\Rules\BsDate as BsDateRule;

$validated = $request->validate([
    'issue_date' => ['required', new BsDateRule],
    'joining_date' => ['required', new BsDateRule(min: '2070-01-01', max: '2090-12-30')],
    'review_date' => ['required', new BsDateRule(after: '2082-01-01', before: '2085-01-01')],
    'legacy_date' => ['nullable', new BsDateRule(format: 'd/m/Y')],
    'published_on' => ['nullable', new AdDateRule(min: '2000-01-01', max: '2040-12-31')],
]);
```

| Argument | Meaning |
| --- | --- |
| `min: '2082-01-10'` | Inclusive lower bound (date must be on or after it) |
| `max: '2082-12-30'` | Inclusive upper bound (date must be on or before it) |
| `after: '2082-01-10'` | Exclusive lower bound (date must be strictly after it) |
| `before: '2082-01-20'` | Exclusive upper bound (date must be strictly before it) |
| `format: 'Y-m-d'` | Format expected for the input value; defaults to `Y-m-d` |

Behaviour details:

- Bounds are always written in `Y-m-d` format. An invalid bound throws `InvalidArgumentException` when the rule is constructed, so configuration mistakes fail early.
- `BsDateRule` accepts a BS date string in the configured `format` or a `BsDate` object. `AdDateRule` accepts an AD date string or an `AdDate` object. Passing the wrong calendar's object, an out-of-range date, an invalid calendar date, or a mismatched string fails validation normally.
- Laravel's normal `required` / `nullable` handling applies. Add `required` if empty or `null` values should fail; add `nullable` if they should be skipped.
- Failure messages use `:attribute`, so Laravel's attribute name and custom attribute labels are applied:

| Situation | Message for attribute `issue_date` |
| --- | --- |
| Invalid BS value | `The issue date must be a valid Bikram Sambat date in Y-m-d format.` |
| Below `min` | `The issue date must be on or after 2082-01-10.` |
| Above `max` | `The issue date must be on or before 2082-12-30.` |
| Not strictly after `after` | `The issue date must be after 2082-01-10.` |
| Not strictly before `before` | `The issue date must be before 2082-01-20.` |

For example:

```php
$validator = Validator::make(
    ['issue_date' => '2082-01-09'],
    ['issue_date' => [new BsDateRule(min: '2082-01-10')]],
);

$validator->fails();                                // true
$validator->errors()->first('issue_date');          // "The issue date must be on or after 2082-01-10."
```

### Exceptions

All package exceptions extend `Aansh\BikramSambat\Exceptions\NepaliDateException`, which itself extends `InvalidArgumentException`:

| Exception | Raised when |
| --- | --- |
| `InvalidDateException` | A date is invalid, out of range, does not match the format, or an input type is unsupported |
| `InvalidFormatException` | An input format string is invalid (unsupported, repeated, or missing tokens) |
| `InvalidLocaleException` | A locale is not `en` or `ne` |

`context()` returns structured details suitable for logging:

```php
try {
    BikramSambat::fromBs('2081-01-32');
} catch (NepaliDateException $exception) {
    $exception->getMessage();
    // "2081-01-32 is not a valid BS date: month 01 of 2081 has 31 days."
    $exception->context();
    // ['calendar' => 'bs', 'year' => 2081, 'month' => 1, 'day' => 32, 'max_day' => 31]
}
```

## Eloquent casts and query scopes

### Casts

Store BS and AD dates in fixed `Y-m-d` string columns and expose them as value objects:

```php
use Aansh\BikramSambat\Casts\AdDateCast;
use Aansh\BikramSambat\Casts\BsDateCast;
use Aansh\BikramSambat\Concerns\HasBikramSambatDates;
use Illuminate\Database\Eloquent\Model;

final class Employee extends Model
{
    use HasBikramSambatDates; // only needed for the query scopes below

    protected function casts(): array
    {
        return [
            'issued_on' => BsDateCast::class,
            'joined_on' => AdDateCast::class,
        ];
    }
}
```

```php
$employee->issued_on = new BsDate(2082, 1, 15);
$employee->issued_on = '2082-01-15';           // validated and normalized to "2082-01-15"
$employee->issued_on = null;
$employee->joined_on = new AdDate(2025, 4, 28);
$employee->joined_on = '2025-04-28';
$employee->save();

$fresh = $employee->fresh();

$fresh->issued_on;                             // BsDate(2082, 1, 15)
$fresh->joined_on;                             // AdDate(2025, 4, 28)
$fresh->issued_on->format('l, j F Y', 'en');   // "Monday, 15 Baisakh 2082"
$fresh->toArray()['issued_on'];                // "2082-01-15"
```

- `BsDateCast` reads and writes BS dates; `AdDateCast` reads and writes Gregorian dates.
- Both casts accept their date object, a `Y-m-d` string, or `null`. Anything else, an invalid date, or an object from the wrong calendar throws `InvalidDateException`.
- Values read from the database are validated too; corrupt stored data fails loudly instead of turning into `null`.
- When a model is serialized with `toArray()` or `toJson()`, cast attributes are emitted as ISO date strings, not nested detail arrays.
- The database receives plain `Y-m-d` strings. Casts are strict about that format; if a legacy column stores another format, normalize it in an accessor or custom cast before using these classes.

### Query scopes

Add the `HasBikramSambatDates` trait to a model to filter BS-date columns without converting them in SQL:

```php
use Aansh\BikramSambat\Concerns\HasBikramSambatDates;

final class Employee extends Model
{
    use HasBikramSambatDates;
}
```

| Scope | SQL meaning |
| --- | --- |
| `whereBsDate($column, $date)` | `$column = $date` |
| `whereBsBetween($column, $from, $to)` | Inclusive range (`>= $from` and `<= $to`) |
| `whereBsBefore($column, $date)` | `$column < $date` (exclusive) |
| `whereBsAfter($column, $date)` | `$column > $date` (exclusive) |
| `whereBsInMonth($column, $year, $month)` | Every day in the given BS month |
| `whereBsInYear($column, $year)` | Every day in the given BS year |

```php
Employee::query()
    ->whereBsInYear('issued_on', 2082)
    ->whereBsAfter('issued_on', '2082-01-01')
    ->whereBsBefore('issued_on', '2082-07-01')
    ->orderBy('issued_on')
    ->get();

Employee::query()->whereBsDate('issued_on', new BsDate(2082, 1, 15))->get();

Employee::query()->whereBsBetween(
    'issued_on',
    new BsDate(2082, 1, 1),
    new BsDate(2082, 1, 31),
)->get();

Employee::query()->whereBsInMonth('issued_on', 2082, 1)->get();
```

- Every date argument accepts a `BsDate` or a `Y-m-d` string. Invalid strings throw `InvalidDateException`.
- `whereBsBetween()` throws `InvalidArgumentException` when `$from` is after `$to`.
- BS dates in fixed `Y-m-d` form sort chronologically as plain strings, so these scopes are index-friendly on `CHAR(10)` / `VARCHAR(10)` columns and need no database-specific date functions.
- The trait only adds Eloquent local scopes; it performs no automatic casting. Combine it with `BsDateCast` when you want both object attributes and query helpers.

## Helpers

Two global helpers cover the most common string-to-string conversions. They use the configured format and locale when the optional arguments are omitted.

```php
bs_date('1996-04-22');                         // "2053-01-10"
bs_date('1996-04-22', 'l, j F Y', 'en');       // "Monday, 10 Baisakh 2053"
bs_date('1996-04-22', 'l, j F Y', 'ne');       // "सोमबार, १० बैशाख २०५३"
bs_date(['year' => 1996, 'month' => 4, 'day' => 22]);

ad_date('2053-01-10');                         // "1996-04-22"
ad_date('2053-01-10', 'l, jS F Y', 'en');      // "Monday, 22nd April 1996"
ad_date('2053-01-10', 'l, j F Y', 'ne');       // "सोमबार, २२ अप्रिल १९९६"
```

`bs_date()` accepts anything `BikramSambat::fromAd()` accepts (string, `DateTimeInterface`, integer timestamp, or array). `ad_date()` accepts anything `BikramSambat::fromBs()` accepts (string or array).

## Blade directives

| Directive | Converts | Example |
| --- | --- | --- |
| `@bsDate(...)` | AD input to a formatted BS string | `@bsDate('1996-04-22', 'l, j F Y', 'en')` |
| `@adDate(...)` | BS input to a formatted AD string | `@adDate('2080-01-01', 'l, j F Y', 'en')` |

```blade
{{-- 2053-01-10 --}}
@bsDate('1996-04-22')

{{-- Monday, 10 Baisakh 2053 --}}
@bsDate('1996-04-22', 'l, j F Y', 'en')

{{-- सोमबार, १० बैशाख २०५३ --}}
@bsDate('1996-04-22', 'l, j F Y', 'ne')

{{-- Friday, 14 April 2023 --}}
@adDate('2080-01-01', 'l, j F Y', 'en')

{{-- Today in Nepal, in Nepali --}}
@bsDate(now('Asia/Kathmandu'), 'l, j F Y', 'ne')
```

The argument list is passed to the helper unchanged, so formats containing commas work without escaping. Directive output is passed through Laravel's `e()` helper and is therefore HTML-escaped.

## Artisan commands

### Convert a single date

```bash
php artisan bikram-sambat:convert 1996-04-22
# 1996-04-22 (AD) -> 2053-01-10 (BS)
# Formatted: 2053-01-10

php artisan bikram-sambat:convert 1996-04-22 --format="l, j F Y" --locale=en
# 1996-04-22 (AD) -> 2053-01-10 (BS)
# Formatted: Monday, 10 Baisakh 2053

php artisan bikram-sambat:convert 01/01/2080 --from=bs --input-format=d/m/Y --format="l, jS F Y"
# 2080-01-01 (BS) -> 2023-04-14 (AD)
# Formatted: Friday, 14th April 2023

php artisan bikram-sambat:convert 1996-04-22 --format="l, j F Y" --locale=en --json
```

Options: `--from=ad|bs` (default `ad`), `--to=ad|bs` (defaults to the other calendar), `--input-format=Y-m-d`, `--format=`, `--locale=`, `--json`. The words `gregorian` / `english` are accepted for `ad`, and `nepali` / `bikram-sambat` for `bs`.

The JSON form is:

```json
{
  "input": { "calendar": "ad", "date": "1996-04-22" },
  "output": {
    "calendar": "bs",
    "date": "2053-01-10",
    "formatted": "Monday, 10 Baisakh 2053"
  },
  "format": "l, j F Y",
  "locale": "en"
}
```

### Show today

```bash
php artisan bikram-sambat:today --format="l, j F Y" --locale=en
# AD 1996-04-22 | Monday, 22 April 1996
# BS 2053-01-10 | Monday, 10 Baisakh 2053

php artisan bikram-sambat:today --timezone=Asia/Kathmandu --json
```

The raw ISO date on each line stays in ASCII; only the formatted value follows the requested locale. The timezone resolution order is `--timezone`, the package configuration, `app.timezone`, then PHP's default timezone.

### Convert a date range

```bash
php artisan bikram-sambat:range 2080-01-01 2080-01-03 --from-calendar=bs --format="l, j F Y"
# 2080-01-01 -> 2023-04-14 | Friday, 14 April 2023
# 2080-01-02 -> 2023-04-15 | Saturday, 15 April 2023
# 2080-01-03 -> 2023-04-16 | Sunday, 16 April 2023

php artisan bikram-sambat:range 2023-04-14 2023-04-16 --json
```

Options: `--from-calendar=ad|bs` (default `ad`), `--to-calendar=ad|bs` (defaults to the other calendar), `--format=`, `--locale=`, `--limit=366`, `--json`. Ranges longer than the limit fail instead of silently truncating; raise the limit when you need a longer span.

### Display a calendar month

```bash
php artisan bikram-sambat:calendar 2082 1
```

```text
Baisakh 2082 (2082-01)
+-----+-----+-----+-----+-----+-----+-----+
| Sun | Mon | Tue | Wed | Thu | Fri | Sat |
+-----+-----+-----+-----+-----+-----+-----+
|     | 1   | 2   | 3   | 4   | 5   | 6   |
| 7   | 8   | 9   | 10  | 11  | 12  | 13  |
| 14  | 15  | 16  | 17  | 18  | 19  | 20  |
| 21  | 22  | 23  | 24  | 25  | 26  | 27  |
| 28  | 29  | 30  | 31  |     |     |     |
+-----+-----+-----+-----+-----+-----+-----+
```

Options:

| Option | Meaning |
| --- | --- |
| `--week-start=0..6` | First weekday column; defaults to `week_start` configuration |
| `--fill` | Fill leading/trailing blanks with adjacent-month dates (`2/1` style in the table) |
| `--locale=en\|ne` | Weekday header language and digit style; defaults to `locale` configuration |
| `--json` | Print the grid as JSON, including each cell's BS date, AD equivalent, day number, and `in_month` flag |

```bash
php artisan bikram-sambat:calendar 2082 1 --week-start=1 --fill --locale=ne --json
```

```json
{
  "year": 2082,
  "month": 1,
  "month_name": "बैशाख",
  "week_starts_on": 1,
  "fill_adjacent": true,
  "locale": "ne",
  "weekdays": ["सोम", "मंगल", "बुध", "बिहि", "शुक्र", "शनि", "आइत"],
  "weeks": [
    [
      { "bs": "2082-01-01", "ad": "2025-04-14", "day": 1, "in_month": true },
      { "bs": "2082-01-02", "ad": "2025-04-15", "day": 2, "in_month": true }
    ]
  ]
}
```

The JSON example is abbreviated and compacted for readability; every week always has seven cells, and the command pretty-prints the real output. Cells are `null` when `--fill` is not used. The human table starts with the localized month title and weekday headers.

### Programmatic calendar grids

The same grid is available as PHP data through `BsMonth`:

```php
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\BsMonth;

$month = BikramSambat::month(2082, 1);        // BsMonth(2082, 1), week starts Sunday
$month = BsMonth::make(2082, 1, weekStartsOn: 1, fillAdjacent: true);

$month->year;                                  // 2082
$month->month;                                 // 1
$month->daysInMonth;                           // 31
$month->weekStartsOn;                          // 1
$month->fillAdjacent;                          // true
$month->firstDay();                            // BsDate 2082-01-01
$month->lastDay();                             // BsDate 2082-01-31
$month->firstWeekday();                        // 1 (Monday)
$month->weekdayNames('en');                    // ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
$month->weekdayNames('ne', short: false);      // ['सोमबार', 'मंगलबार', ...]
$month->weeks();                               // list<list<BsDate|null>>, seven cells per week
$month->weeks()[0][0];                         // BsDate 2082-01-01

// Raw grid rows via the manager/facade (same as $month->weeks()).
$grid = BikramSambat::monthGrid(2082, 1, weekStartsOn: 0, fillAdjacent: false);
$grid[0][0];                                   // null (Baisakh 1, 2082 is a Monday)
$grid[0][1];                                   // BsDate 2082-01-01

// Structured, JSON-ready view.
$array = $month->toArray('en');
$json = json_encode($month);                   // uses configured locale, short weekday names
```

Grid rules:

- Every week row contains exactly seven cells, even the first and last row.
- Empty cells are `null` unless `fillAdjacent: true`, in which case they are real `BsDate` objects from the previous or next month.
- `fillAdjacent` requires the adjacent dates to exist in the supported table; filling before `2000-01-01` or after `2099-12-30` throws `InvalidDateException`.
- `BsMonth::make()` and the manager methods use `config('bikram-sambat.week_start')` when `weekStartsOn` is omitted. `new BsMonth($year, $month)` defaults explicitly to Sunday (`0`).
- Invalid years, months, and week numbers are rejected immediately. Unknown locales throw `InvalidLocaleException`.
- `toArray(?string $locale = null, bool $shortWeekdays = true)` returns numeric metadata, localized month/weekday names, and ISO date strings inside the week rows. `jsonSerialize()` uses the configured defaults.

## Supported range and calendar data

| Calendar | First supported date | Last supported date |
| --- | --- | --- |
| Bikram Sambat (BS) | `2000-01-01` | `2099-12-30` |
| Gregorian (AD) | `1943-04-14` | `2043-04-13` |

These two ranges describe exactly the same set of 36,525 days.

Bikram Sambat month lengths are not generated by a formula; they come from published patro tables and change from year to year. The package stores all 1,200 month lengths in a compact catalog and builds cumulative month offsets once per process. Conversion is then O(log n) binary search plus constant-time Gregorian arithmetic.

> **Data accuracy note:** Recent and future BS years are projections until Nepal's calendar authorities publish official month lengths, and different published tables can disagree by a day. Month lengths in this package follow one consistent catalog, including for projected later years. For legal, financial, or officially filed documents, confirm the date against the current official Nepali patro.

## Testing

```bash
composer test      # PHPUnit
composer lint      # Pint style check
composer analyse   # PHPStan, level max
```

The test suite includes an exhaustive round-trip of every day in the supported range, plus validation rules, Eloquent casts and query scopes on in-memory SQLite, fiscal and period helpers, `diffForHumans()`, Carbon conversion, `BsMonth` grids, the calendar command, Blade directives, helpers, and the original conversion/formatting suite.

## License

GPL-3.0-only. See [LICENSE](LICENSE).
