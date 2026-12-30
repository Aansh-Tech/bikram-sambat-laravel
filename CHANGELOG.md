# Changelog

All notable changes to this package are documented here.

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
