<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\NepaliDateException;
use Aansh\BikramSambat\Internal\Calendar;
use Aansh\BikramSambat\Internal\DateParser;
use Aansh\BikramSambat\Internal\Defaults;
use Aansh\BikramSambat\Internal\Numerals;
use Aansh\BikramSambat\Internal\RelativeTime;
use Carbon\Carbon;
use DateTimeInterface;

/**
 * Entry point for parsing dates, reading calendar facts and translating
 * relative-time phrases. Resolve it through the BikramSambat facade, the
 * bs_date()/ad_date() helpers, or instantiate it directly.
 */
final class BikramSambat
{
    /**
     * Parse an AD (Gregorian) date into an immutable AdDate.
     *
     * Strings are parsed using $format. Integers are treated as Unix
     * timestamps in $timezone (or the configured default timezone). Arrays
     * need year, month and day keys. DateTimeInterface instances are used
     * as-is. Numeric strings are never guessed as timestamps.
     */
    public function fromAd(mixed $value, string $format = 'Y-m-d', ?string $timezone = null): AdDate
    {
        if ($value instanceof AdDate) {
            return $value;
        }

        if ($value instanceof BsDate) {
            throw new InvalidDateException(
                'A BS date cannot be parsed as an AD date. Use fromBs() instead.',
                ['input_type' => BsDate::class],
            );
        }

        if ($value instanceof DateTimeInterface) {
            return AdDate::fromDateTime($value);
        }

        if (is_int($value)) {
            return AdDate::fromTimestamp($value, $timezone);
        }

        if (is_array($value)) {
            [$year, $month, $day] = self::readArrayParts($value);

            return new AdDate($year, $month, $day);
        }

        if (is_string($value)) {
            [$year, $month, $day] = DateParser::parse($value, $format);

            return new AdDate($year, $month, $day);
        }

        throw new InvalidDateException(
            sprintf('Unsupported AD date input of type [%s].', get_debug_type($value)),
            ['input_type' => get_debug_type($value)],
        );
    }

    /**
     * Parse a Bikram Sambat date into an immutable BsDate.
     *
     * Strings are parsed using $format. Arrays need year, month and day keys.
     * Timestamps and DateTimeInterface instances are rejected because they
     * describe Gregorian instants, not Bikram Sambat dates.
     */
    public function fromBs(mixed $value, string $format = 'Y-m-d'): BsDate
    {
        if ($value instanceof BsDate) {
            return $value;
        }

        if (is_array($value)) {
            [$year, $month, $day] = self::readArrayParts($value);

            return new BsDate($year, $month, $day);
        }

        if (is_string($value)) {
            [$year, $month, $day] = DateParser::parse($value, $format);

            return new BsDate($year, $month, $day);
        }

        throw new InvalidDateException(
            'BS dates must be provided as a date string or an array with year, month and day keys.',
            ['input_type' => get_debug_type($value)],
        );
    }

    /**
     * Build an AD date from a Unix timestamp in the given or configured timezone.
     */
    public function fromTimestamp(int $timestamp, ?string $timezone = null): AdDate
    {
        return AdDate::fromTimestamp($timestamp, $timezone);
    }

    /**
     * Today's Gregorian date in the given timezone, the package timezone,
     * or the application timezone, in that order.
     */
    public function today(?string $timezone = null): AdDate
    {
        return AdDate::fromDateTime(Carbon::now($timezone ?? Defaults::timezone()));
    }

    public function todayBs(?string $timezone = null): BsDate
    {
        return $this->today($timezone)->toBs();
    }

    public function daysInBsMonth(int $year, int $month): int
    {
        return Calendar::bsMonthLength($year, $month);
    }

    public function daysInBsYear(int $year): int
    {
        return Calendar::bsYearLength($year);
    }

    /**
     * Build a Bikram Sambat month laid out as calendar weeks.
     */
    public function month(
        int $year,
        int $month,
        ?int $weekStartsOn = null,
        bool $fillAdjacent = false,
    ): BsMonth {
        return BsMonth::make($year, $month, $weekStartsOn, $fillAdjacent);
    }

    /**
     * Calendar rows for a Bikram Sambat month, each containing seven cells.
     *
     * @return list<list<BsDate|null>>
     */
    public function monthGrid(
        int $year,
        int $month,
        ?int $weekStartsOn = null,
        bool $fillAdjacent = false,
    ): array {
        return $this->month($year, $month, $weekStartsOn, $fillAdjacent)->weeks();
    }

    public function isValidBs(int $year, int $month, int $day): bool
    {
        try {
            new BsDate($year, $month, $day);

            return true;
        } catch (NepaliDateException) {
            return false;
        }
    }

    public function isValidAd(int $year, int $month, int $day): bool
    {
        try {
            new AdDate($year, $month, $day);

            return true;
        } catch (NepaliDateException) {
            return false;
        }
    }

    /**
     * Translate a simple English relative-time phrase such as "2 days ago"
     * or "in 3 hours" into Nepali. Unrecognized phrases are returned trimmed.
     */
    public function relativeToNepali(string $phrase): string
    {
        return RelativeTime::toNepali($phrase);
    }

    /**
     * Convert every ASCII digit in the value to its Devanagari counterpart.
     */
    public function nepaliDigits(int|string $value): string
    {
        return Numerals::toNepali($value);
    }

    /**
     * @param  array<mixed>  $parts
     * @return array{int, int, int}
     */
    private static function readArrayParts(array $parts): array
    {
        $values = [];

        foreach (['year', 'month', 'day'] as $field) {
            if (! array_key_exists($field, $parts)) {
                throw new InvalidDateException(
                    'Array date input must contain year, month and day keys.',
                    ['missing' => $field, 'keys' => array_keys($parts)],
                );
            }

            $value = $parts[$field];

            if (is_int($value)) {
                $values[] = $value;

                continue;
            }

            if (is_string($value) && preg_match('/\A-?[0-9]+\z/', $value) === 1) {
                $values[] = (int) $value;

                continue;
            }

            throw new InvalidDateException(
                "Array date field [{$field}] must be an integer or an integer string.",
                ['field' => $field, 'value' => $value],
            );
        }

        return [$values[0], $values[1], $values[2]];
    }
}
