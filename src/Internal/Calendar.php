<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use Aansh\BikramSambat\Exceptions\InvalidDateException;

/**
 * Bikram Sambat month-length table and calendar arithmetic.
 *
 * Each entry in PACKED_MONTH_LENGTHS holds twelve digits for one BS year.
 * A digit encodes the month length as (length - 29), so 29, 30, 31 and 32
 * days become 0, 1, 2 and 3 respectively. Offsets into the table are built
 * once per process and then searched with binary search.
 *
 * @internal
 */
final class Calendar
{
    public const int START_YEAR = 2000;

    public const int END_YEAR = 2099;

    private const int MONTHS_PER_YEAR = 12;

    private const int TOTAL_MONTHS = 1200;

    private const int AD_START_YEAR = 1943;

    private const int AD_START_MONTH = 4;

    private const int AD_START_DAY = 14;

    /**
     * Years 2000 through 2099, in order.
     *
     * @var list<string>
     */
    private const array PACKED_MONTH_LENGTHS = [
        '132321110102', // 2000
        '223222101011', // 2001
        '223321101011', // 2002
        '232321110012', // 2003
        '132321110102', // 2004
        '223222101011', // 2005
        '223321101011', // 2006
        '232321110012', // 2007
        '222322011002', // 2008
        '223222101011', // 2009
        '223321101011', // 2010
        '232321110012', // 2011
        '222322011011', // 2012
        '223222101011', // 2013
        '223321101011', // 2014
        '232321110012', // 2015
        '222322011011', // 2016
        '223222101011', // 2017
        '232321101011', // 2018
        '232321110102', // 2019
        '222322101011', // 2020
        '223222101011', // 2021
        '232321110011', // 2022
        '232321110102', // 2023
        '222322101011', // 2024
        '223222101011', // 2025
        '232321110012', // 2026
        '132321110102', // 2027
        '223222101011', // 2028
        '223231101011', // 2029
        '232321110012', // 2030
        '132321110102', // 2031
        '223222101011', // 2032
        '223321101011', // 2033
        '232321110012', // 2034
        '132322011002', // 2035
        '223222101011', // 2036
        '223321101011', // 2037
        '232321110012', // 2038
        '222322011011', // 2039
        '223222101011', // 2040
        '223321101011', // 2041
        '232321110012', // 2042
        '222322011011', // 2043
        '223222101011', // 2044
        '232321101011', // 2045
        '232321110012', // 2046
        '222322101011', // 2047
        '223222101011', // 2048
        '232321110011', // 2049
        '232321110102', // 2050
        '222322101011', // 2051
        '223222101011', // 2052
        '232321110011', // 2053
        '232321110102', // 2054
        '223222101011', // 2055
        '223231101011', // 2056
        '232321110012', // 2057
        '132321110102', // 2058
        '223222101011', // 2059
        '223321101011', // 2060
        '232321110012', // 2061
        '222322010102', // 2062
        '223222101011', // 2063
        '223321101011', // 2064
        '232321110012', // 2065
        '222322011002', // 2066
        '223222101011', // 2067
        '223321101011', // 2068
        '232321110012', // 2069
        '222322011011', // 2070
        '223222101011', // 2071
        '232321101011', // 2072
        '232321110012', // 2073
        '222322101011', // 2074
        '223222101011', // 2075
        '232321110011', // 2076
        '232321110102', // 2077
        '222322101011', // 2078
        '223222101011', // 2079
        '232321110011', // 2080
        '232321110102', // 2081
        '223222101011', // 2082
        '223222101011', // 2083
        '223221110111', // 2084
        '232312110111', // 2085
        '132321110111', // 2086
        '223222101111', // 2087
        '123312110111', // 2088
        '132321110111', // 2089
        '132321110111', // 2090
        '223222110111', // 2091
        '123321110111', // 2092
        '132321110111', // 2093
        '223221110111', // 2094
        '223222101111', // 2095
        '123321101011', // 2096
        '232321110111', // 2097
        '223222010102', // 2098
        '223222100111', // 2099
    ];

    /**
     * Cumulative day offsets for every month start, plus the end-of-table
     * sentinel at index 1200.
     *
     * @var list<int>|null
     */
    private static ?array $monthStarts = null;

    public static function assertValidBs(int $year, int $month, int $day): void
    {
        self::assertBsYear($year);
        self::assertBsMonth($month);

        $maximum = self::rawMonthLength($year, $month);

        if ($day < 1 || $day > $maximum) {
            throw new InvalidDateException(
                sprintf(
                    '%04d-%02d-%02d is not a valid BS date: month %02d of %d has %d days.',
                    $year,
                    $month,
                    $day,
                    $month,
                    $year,
                    $maximum,
                ),
                ['calendar' => 'bs', 'year' => $year, 'month' => $month, 'day' => $day, 'max_day' => $maximum],
            );
        }
    }

    public static function assertValidAd(int $year, int $month, int $day): void
    {
        if (! checkdate($month, $day, $year)) {
            throw new InvalidDateException(
                sprintf('%04d-%02d-%02d is not a valid AD date.', $year, $month, $day),
                ['calendar' => 'ad', 'year' => $year, 'month' => $month, 'day' => $day],
            );
        }

        $absolute = Gregorian::toAbsolute($year, $month, $day);

        if ($absolute < self::adStartAbsolute() || $absolute > self::adEndAbsolute()) {
            [$startYear, $startMonth, $startDay] = Gregorian::fromAbsolute(self::adStartAbsolute());
            [$endYear, $endMonth, $endDay] = Gregorian::fromAbsolute(self::adEndAbsolute());

            throw new InvalidDateException(
                sprintf(
                    '%04d-%02d-%02d AD is outside the supported range %04d-%02d-%02d to %04d-%02d-%02d.',
                    $year,
                    $month,
                    $day,
                    $startYear,
                    $startMonth,
                    $startDay,
                    $endYear,
                    $endMonth,
                    $endDay,
                ),
                [
                    'calendar' => 'ad',
                    'year' => $year,
                    'month' => $month,
                    'day' => $day,
                    'min' => sprintf('%04d-%02d-%02d', $startYear, $startMonth, $startDay),
                    'max' => sprintf('%04d-%02d-%02d', $endYear, $endMonth, $endDay),
                ],
            );
        }
    }

    public static function bsMonthLength(int $year, int $month): int
    {
        self::assertBsYear($year);
        self::assertBsMonth($month);

        return self::rawMonthLength($year, $month);
    }

    public static function bsYearLength(int $year): int
    {
        self::assertBsYear($year);

        $total = 0;

        foreach (str_split(self::PACKED_MONTH_LENGTHS[$year - self::START_YEAR]) as $encoded) {
            $total += ord($encoded) - 19;
        }

        return $total;
    }

    public static function bsToAbsolute(int $year, int $month, int $day): int
    {
        self::assertValidBs($year, $month, $day);

        $starts = self::monthStarts();
        $index = self::monthIndex($year, $month);

        return self::adStartAbsolute() + $starts[$index] + $day - 1;
    }

    public static function adToAbsolute(int $year, int $month, int $day): int
    {
        self::assertValidAd($year, $month, $day);

        return Gregorian::toAbsolute($year, $month, $day);
    }

    /**
     * @return array{int, int, int} [year, month, day]
     */
    public static function absoluteToBs(int $absolute): array
    {
        $offset = $absolute - self::adStartAbsolute();
        $totalDays = self::totalDays();

        if ($offset < 0 || $offset >= $totalDays) {
            throw new InvalidDateException(
                'The date falls outside the supported Bikram Sambat range.',
                ['absolute_day' => $absolute],
            );
        }

        $starts = self::monthStarts();
        $low = 0;
        $high = self::TOTAL_MONTHS - 1;

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($starts[$middle] <= $offset) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        $year = self::START_YEAR + intdiv($low, self::MONTHS_PER_YEAR);
        $month = $low % self::MONTHS_PER_YEAR + 1;
        $day = $offset - $starts[$low] + 1;

        return [$year, $month, $day];
    }

    /**
     * @return array{int, int, int} [year, month, day]
     */
    public static function absoluteToAd(int $absolute): array
    {
        return Gregorian::fromAbsolute($absolute);
    }

    /**
     * Sunday is 0 and Saturday is 6.
     */
    public static function weekdayFromAbsolute(int $absolute): int
    {
        return (($absolute + 4) % 7 + 7) % 7;
    }

    public static function dayOfYearBs(int $year, int $month, int $day): int
    {
        $packed = self::PACKED_MONTH_LENGTHS[$year - self::START_YEAR];
        $total = 0;

        for ($index = 0; $index < $month - 1; $index++) {
            $total += ord($packed[$index]) - 19;
        }

        return $total + $day;
    }

    public static function dayOfYearAd(int $year, int $month, int $day): int
    {
        return Gregorian::toAbsolute($year, $month, $day) - Gregorian::toAbsolute($year, 1, 1) + 1;
    }

    public static function totalDays(): int
    {
        return self::monthStarts()[self::TOTAL_MONTHS];
    }

    public static function adStartAbsolute(): int
    {
        return Gregorian::toAbsolute(self::AD_START_YEAR, self::AD_START_MONTH, self::AD_START_DAY);
    }

    public static function adEndAbsolute(): int
    {
        return self::adStartAbsolute() + self::totalDays() - 1;
    }

    private static function assertBsYear(int $year): void
    {
        if ($year < self::START_YEAR || $year > self::END_YEAR) {
            throw new InvalidDateException(
                sprintf('BS year %d is outside the supported range %d-%d.', $year, self::START_YEAR, self::END_YEAR),
                ['calendar' => 'bs', 'year' => $year, 'min' => self::START_YEAR, 'max' => self::END_YEAR],
            );
        }
    }

    private static function assertBsMonth(int $month): void
    {
        if ($month < 1 || $month > self::MONTHS_PER_YEAR) {
            throw new InvalidDateException(
                sprintf('BS month %d is outside the range 1-%d.', $month, self::MONTHS_PER_YEAR),
                ['calendar' => 'bs', 'month' => $month, 'min' => 1, 'max' => self::MONTHS_PER_YEAR],
            );
        }
    }

    private static function rawMonthLength(int $year, int $month): int
    {
        $packed = self::PACKED_MONTH_LENGTHS[$year - self::START_YEAR];

        return ord($packed[$month - 1]) - 19;
    }

    private static function monthIndex(int $year, int $month): int
    {
        return ($year - self::START_YEAR) * self::MONTHS_PER_YEAR + ($month - 1);
    }

    /**
     * @return list<int>
     */
    private static function monthStarts(): array
    {
        if (self::$monthStarts !== null) {
            return self::$monthStarts;
        }

        $starts = [0];
        $offset = 0;

        foreach (self::PACKED_MONTH_LENGTHS as $packed) {
            foreach (str_split($packed) as $encoded) {
                $offset += ord($encoded) - 19;
                $starts[] = $offset;
            }
        }

        return self::$monthStarts = $starts;
    }
}
