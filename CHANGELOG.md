# Changelog

All notable changes to this package are documented here.

## 1.1.0 - 2026-12-30

### Added

- **Laravel validation rules:** `Rules\BsDate` and `Rules\AdDate` implementing `ValidationRule`, with inclusive `min`/`max`, exclusive `after`/`before`, custom input `format`, date-object support, Laravel attribute message interpolation, early bound validation, and `Validator` / `FormRequest` integration.
- **Eloquent casts:** `Casts\BsDateCast` and `Casts\AdDateCast` implementing `CastsAttributes` and `SerializesCastableAttributes`, storing ISO `Y-m-d` strings, returning immutable date objects, validating both writes and reads, and serializing to scalar ISO strings in `toArray()` / JSON.
- **Eloquent query scopes:** `Concerns\HasBikramSambatDates` trait with `whereBsDate`, `whereBsBetween`, `whereBsBefore`, `whereBsAfter`, `whereBsInMonth`, and `whereBsInYear` local scopes that accept `BsDate` objects or `Y-m-d` strings.
- **Period helpers on both date objects:** `startOfWeek()`, `endOfWeek()`, `isWeekend()`, `startOfMonth()`, `endOfMonth()`, `startOfYear()`, and `endOfYear()`.
- **Fiscal-year helpers on `BsDate`:** `fiscalYearStartYear()`, `fiscalYear()`, `fiscalQuarter()`, `startOfFiscalYear()`, `endOfFiscalYear()`, and `isInFiscalYear()` using Nepal's Shrawan-to-Asar fiscal calendar.
- **Human differences:** `diffForHumans()` on `BsDate` and `AdDate`, supporting English and Nepali, cross-calendar comparisons, and comparison with today when no date is supplied.
- **Carbon interop:** `toCarbon()`, `toCarbonImmutable()`, and `fromCarbon()` on both date objects, plus `fromString()` string factories.
- **Calendar grids:** `BsMonth` value object, `BikramSambat::month()`, and `BikramSambat::monthGrid()` with configurable week start, localized weekday headers, padded or adjacent-filled cells, and structured arrays/JSON.
- **Calendar command:** `bikram-sambat:calendar {year} {month}` with `--week-start`, `--fill`, `--locale`, and `--json`.
- **Configuration:** `week_start` (`BIKRAM_SAMBAT_WEEK_START`) and `weekend_days` settings.
- **Dependency:** explicit `illuminate/database` requirement for the Eloquent cast and scope support.

### Changed

- `phpstan.neon.dist` now analyses the Eloquent test fixture so the `HasBikramSambatDates` trait is checked in the context of a real model.

## 1.0.0 - 2026-12-30

### Added

- Immutable `AdDate` and `BsDate` value objects with validation, conversion, date arithmetic, day facts, arrays, and JSON serialization.
- Table-driven BS conversion for years 2000 through 2099 (AD 1943-04-14 through 2043-04-13), using precomputed month offsets and binary search.
- Strict input parsing with a compact format-token language and escaped literals.
- Localized formatting in English (`en`) and Nepali (`ne`), including Devanagari digits, month names, and weekday names.
- `BikramSambat` manager, facade, and `bs_date()` / `ad_date()` helpers.
- Blade directives `@bsDate` and `@adDate` with HTML-escaped output.
- Artisan commands `bikram-sambat:convert`, `bikram-sambat:today`, and `bikram-sambat:range`, with JSON output and timezone support.
- Boolean validators, `tryFromString()` factories, Nepali digit transliteration, and relative-time translation.
- Publishable configuration for default format, locale, and timezone.
- PHPUnit suite covering exhaustive round-trips, formatting, parsing, validation, Blade, helpers, facade, and commands; PHPStan level max and Pint configuration.
- GitHub Actions CI workflow for tests (PHP 8.3/8.4, Laravel 12/13), static analysis, code style, and Composer validation.
