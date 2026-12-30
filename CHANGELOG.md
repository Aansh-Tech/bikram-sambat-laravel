# Changelog

All notable changes to this package are documented here.

## 1.0.0 - 2026-12-30

Initial public release.

### Added

- Immutable `AdDate` and `BsDate` value objects with validation, conversion, date arithmetic, day facts, arrays, and JSON serialization.
- Table-driven BS conversion for years 2000 through 2099 (AD 1943-04-14 through 2043-04-13), using packed month lengths, precomputed month offsets, binary search, and constant-time Gregorian integer arithmetic.
- Strict input parsing with a compact format-token language, escaped literals, custom formats, and explicit handling of strings, arrays, timestamps, and `DateTimeInterface` values.
- Localized formatting in English (`en`) and Nepali (`ne`), including Devanagari digits, month names, weekday names, short forms, ordinal suffixes, and the `Y y F M m n d j l D S N w z t` output tokens.
- `BikramSambat` manager with fluent parsing and conversion, facade, `bs_date()` / `ad_date()` helpers, and `today()` / `todayBs()` / `fromTimestamp()` APIs.
- Laravel validation rules `Rules\BsDate` and `Rules\AdDate` with inclusive `min`/`max`, exclusive `after`/`before`, custom input `format`, date-object support, attribute-aware failure messages, and early bound validation.
- Boolean validators (`isValidBs`, `isValidAd`), `fromString()` / `tryFromString()` factories, and structured exceptions (`InvalidDateException`, `InvalidFormatException`, `InvalidLocaleException`) carrying context.
- Eloquent casts `Casts\BsDateCast` and `Casts\AdDateCast` supporting property access, validated assignment, scalar array/JSON serialization, and strict reads.
- Eloquent query scopes through `Concerns\HasBikramSambatDates`: `whereBsDate`, `whereBsBetween`, `whereBsBefore`, `whereBsAfter`, `whereBsInMonth`, and `whereBsInYear`.
- Period helpers on both date objects: `startOfWeek()`, `endOfWeek()`, `isWeekend()`, `startOfMonth()`, `endOfMonth()`, `startOfYear()`, and `endOfYear()`.
- Nepali fiscal-year helpers on `BsDate`: `fiscalYearStartYear()`, `fiscalYear()`, `fiscalQuarter()`, `startOfFiscalYear()`, `endOfFiscalYear()`, and `isInFiscalYear()`.
- Whole-day human differences with `diffForHumans()` on `BsDate` and `AdDate`, supporting English, Nepali, cross-calendar comparisons, and comparison against today.
- Carbon interop through `toCarbon()`, `toCarbonImmutable()`, and `fromCarbon()` on both date objects.
- Calendar grids through the `BsMonth` value object, `BikramSambat::month()`, and `BikramSambat::monthGrid()`, with configurable week start, localized headers, padded or adjacent-filled cells, and array/JSON output.
- Blade directives `@bsDate` and `@adDate` with intact argument forwarding and HTML-escaped output.
- Artisan commands: `bikram-sambat:convert`, `bikram-sambat:today`, `bikram-sambat:range`, and `bikram-sambat:calendar`, including JSON output, calendar aliases, timezone handling, and range limits.
- Publishable configuration for default format, locale, timezone, week start, and weekend days.
- Nepali digit transliteration and English relative-time phrase translation.
- PHPUnit suite covering exhaustive conversion round-trips, formatting, parsing, validation rules, Eloquent casts and scopes on SQLite, fiscal and period helpers, human differences, Carbon conversion, calendar grids, Blade directives, helpers, facade, and commands; PHPStan level max and Pint configuration.
- GitHub Actions workflows for CI (PHP 8.3/8.4, Laravel 12/13, static analysis, code style, Composer validation) and tag-driven GitHub releases.
