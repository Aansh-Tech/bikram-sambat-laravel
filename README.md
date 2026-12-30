# Bikram Sambat for Laravel

[![Tests](https://github.com/Aansh-Tech/bikram-sambat-laravel/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Aansh-Tech/bikram-sambat-laravel/actions/workflows/ci.yml)
[![License: GPL-3.0-only](https://img.shields.io/badge/license-GPL--3.0--only-blue.svg)](LICENSE)

A Laravel package for working with **Bikram Sambat (BS, नेपाली पात्रो)** and **Gregorian (AD)** dates side by side.

It gives you immutable `AdDate` and `BsDate` objects, a fast table-driven converter, localized formatting in English and Nepali, validation helpers, Blade directives, two global helpers, and Artisan commands for single dates, today, and date ranges.

## Why this package

- **Fast, deterministic conversion.** Month starts are precomputed once and found with binary search, so converting a date never walks day by day. Gregorian arithmetic uses integer day numbers and does not depend on the server timezone.
- **One consistent range.** BS years 2000 through 2099 are supported in both directions, including the full first and last years of that table. There is no separate, mismatched AD cutoff.
- **Immutable value objects.** `AdDate` and `BsDate` validate themselves on construction. Adding days returns a new instance; nothing mutates underneath you.
- **Strict parsing without guesswork.** Numeric strings are parsed with the format you pass, never silently treated as Unix timestamps. Timestamps are accepted only as integers or through `fromTimestamp()`.
- **Two locales, done properly.** English (`en`) and Nepali (`ne`) month names, weekday names, and Devanagari digits, including the `ne` locale for Gregorian dates.
- **Blade directives that handle commas.** `@bsDate($date, 'l, j F Y', 'ne')` works because the argument list is forwarded intact instead of being split on commas.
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

`config/bikram-sambat.php` contains three settings:

```php
return [
    'format' => env('BIKRAM_SAMBAT_FORMAT', 'Y-m-d'),
    'locale' => env('BIKRAM_SAMBAT_LOCALE', 'en'),
    'timezone' => env('BIKRAM_SAMBAT_TIMEZONE'), // null falls back to config('app.timezone')
];
```

| Key | Used by | Notes |
| --- | --- | --- |
| `format` | `format()`, helpers, Blade directives, Artisan commands | Any supported output format string. |
| `locale` | `format()`, helpers, Blade directives, Artisan commands | `en` or `ne`. |
| `timezone` | `today()`, `fromTimestamp()`, `toDateTimeImmutable()` | An IANA timezone such as `Asia/Kathmandu`. When `null`, `app.timezone` is used. |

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
| `addDays(int $days)` / `subDays(int $days)` | New `AdDate`; throws if it leaves the supported range |
| `diffInDays(AdDate $other)` | Whole days from `$other` to this date; negative when this date is earlier |
| `dayOfWeek()` | `0` (Sunday) through `6` (Saturday) |
| `dayOfYear()` | 1-based day of the Gregorian year |
| `daysInMonth()` / `daysInYear()` | Gregorian month and year lengths |
| `toArray()` / `jsonSerialize()` | Localized and numeric details (see below) |
| `toDateTimeImmutable(?string $timezone = null)` | Midnight on that date in the requested/configured timezone |
| `toTimestamp(?string $timezone = null)` | Unix timestamp for that midnight |
| `AdDate::tryFromString($value, $format = 'Y-m-d')` | `AdDate` or `null` |

### `BsDate`

```php
$date = new BsDate(2081, 2, 32);
```

| Method | Result |
| --- | --- |
| `toAd()` | `AdDate(2024, 6, 14)` |
| `format(?string $format = null, ?string $locale = null)` | Formatted string using configured defaults when arguments are omitted |
| `addDays(int $days)` / `subDays(int $days)` | New `BsDate`; throws if it leaves the supported range |
| `diffInDays(BsDate $other)` | Whole days from `$other` to this date; negative when this date is earlier |
| `dayOfWeek()` | `0` (Sunday) through `6` (Saturday) |
| `dayOfYear()` | 1-based day of the Bikram Sambat year |
| `daysInMonth()` / `daysInYear()` | Length of this BS month and year (years may have 364–366 days) |
| `toArray()` / `jsonSerialize()` | Localized and numeric details (see below) |
| `BsDate::tryFromString($value, $format = 'Y-m-d')` | `BsDate` or `null` |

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

The test suite includes an exhaustive round-trip of every day in the supported range.

## License

GPL-3.0-only. See [LICENSE](LICENSE).
