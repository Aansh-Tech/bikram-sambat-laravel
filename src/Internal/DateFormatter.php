<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;

/**
 * @internal
 */
final class DateFormatter
{
    public static function formatBs(BsDate $date, ?string $format = null, ?string $locale = null): string
    {
        $format ??= Defaults::format();
        $resolvedLocale = LocaleData::normalizeLocale($locale);
        $absolute = Calendar::bsToAbsolute($date->year, $date->month, $date->day);

        return self::render(
            format: $format,
            locale: $resolvedLocale,
            year: $date->year,
            month: $date->month,
            day: $date->day,
            dayOfWeek: Calendar::weekdayFromAbsolute($absolute),
            monthName: LocaleData::bsMonth($date->month, $resolvedLocale),
            monthShortName: LocaleData::bsMonthShort($date->month, $resolvedLocale),
            dayOfYear: Calendar::dayOfYearBs($date->year, $date->month, $date->day),
            daysInMonth: Calendar::bsMonthLength($date->year, $date->month),
        );
    }

    public static function formatAd(AdDate $date, ?string $format = null, ?string $locale = null): string
    {
        $format ??= Defaults::format();
        $resolvedLocale = LocaleData::normalizeLocale($locale);
        $absolute = Calendar::adToAbsolute($date->year, $date->month, $date->day);

        return self::render(
            format: $format,
            locale: $resolvedLocale,
            year: $date->year,
            month: $date->month,
            day: $date->day,
            dayOfWeek: Calendar::weekdayFromAbsolute($absolute),
            monthName: LocaleData::adMonth($date->month, $resolvedLocale),
            monthShortName: LocaleData::adMonthShort($date->month, $resolvedLocale),
            dayOfYear: Calendar::dayOfYearAd($date->year, $date->month, $date->day),
            daysInMonth: Gregorian::daysInMonth($date->year, $date->month),
        );
    }

    private static function render(
        string $format,
        string $locale,
        int $year,
        int $month,
        int $day,
        int $dayOfWeek,
        string $monthName,
        string $monthShortName,
        int $dayOfYear,
        int $daysInMonth,
    ): string {
        $tokens = [
            'Y' => Numerals::localize(sprintf('%04d', $year), $locale),
            'y' => Numerals::localize(sprintf('%02d', $year % 100), $locale),
            'F' => $monthName,
            'M' => $monthShortName,
            'm' => Numerals::localize(sprintf('%02d', $month), $locale),
            'n' => Numerals::localize($month, $locale),
            'd' => Numerals::localize(sprintf('%02d', $day), $locale),
            'j' => Numerals::localize($day, $locale),
            'l' => LocaleData::weekday($dayOfWeek, $locale),
            'D' => LocaleData::weekdayShort($dayOfWeek, $locale),
            'S' => $locale === 'en' ? self::ordinalSuffix($day) : '',
            'N' => Numerals::localize($dayOfWeek === 0 ? 7 : $dayOfWeek, $locale),
            'w' => Numerals::localize($dayOfWeek, $locale),
            'z' => Numerals::localize($dayOfYear - 1, $locale),
            't' => Numerals::localize($daysInMonth, $locale),
        ];

        $output = '';
        $length = strlen($format);

        for ($index = 0; $index < $length; $index++) {
            $character = $format[$index];

            if ($character === '\\') {
                if ($index + 1 < $length) {
                    $output .= $format[++$index];
                } else {
                    $output .= '\\';
                }

                continue;
            }

            $output .= $tokens[$character] ?? $character;
        }

        return $output;
    }

    private static function ordinalSuffix(int $day): string
    {
        if ($day % 100 >= 11 && $day % 100 <= 13) {
            return 'th';
        }

        return match ($day % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }
}
