<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

/**
 * Proleptic Gregorian calendar arithmetic using integer day numbers.
 *
 * @internal
 */
final class Gregorian
{
    public static function isLeapYear(int $year): bool
    {
        return ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0;
    }

    public static function daysInMonth(int $year, int $month): int
    {
        return match ($month) {
            2 => self::isLeapYear($year) ? 29 : 28,
            4, 6, 9, 11 => 30,
            default => 31,
        };
    }

    /**
     * Days since 1970-01-01. Dates before the epoch are negative.
     */
    public static function toAbsolute(int $year, int $month, int $day): int
    {
        $adjustedYear = $year - ($month <= 2 ? 1 : 0);
        $era = intdiv($adjustedYear >= 0 ? $adjustedYear : $adjustedYear - 399, 400);
        $yearOfEra = $adjustedYear - $era * 400;
        $dayOfYear = intdiv(153 * ($month + ($month > 2 ? -3 : 9)) + 2, 5) + $day - 1;
        $dayOfEra = $yearOfEra * 365 + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100) + $dayOfYear;

        return $era * 146097 + $dayOfEra - 719468;
    }

    /**
     * @return array{int, int, int} [year, month, day]
     */
    public static function fromAbsolute(int $absolute): array
    {
        $shifted = $absolute + 719468;
        $era = intdiv($shifted >= 0 ? $shifted : $shifted - 146096, 146097);
        $dayOfEra = $shifted - $era * 146097;
        $yearOfEra = intdiv(
            $dayOfEra - intdiv($dayOfEra, 1460) + intdiv($dayOfEra, 36524) - intdiv($dayOfEra, 146096),
            365,
        );
        $year = $yearOfEra + $era * 400;
        $dayOfYear = $dayOfEra - (365 * $yearOfEra + intdiv($yearOfEra, 4) - intdiv($yearOfEra, 100));
        $monthPrime = intdiv(5 * $dayOfYear + 2, 153);
        $day = $dayOfYear - intdiv(153 * $monthPrime + 2, 5) + 1;
        $month = $monthPrime + ($monthPrime < 10 ? 3 : -9);

        return [$year + ($month <= 2 ? 1 : 0), $month, $day];
    }
}
