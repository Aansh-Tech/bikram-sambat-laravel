<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use InvalidArgumentException;

/**
 * Week layout helpers. Weekdays use 0 (Sunday) through 6 (Saturday).
 *
 * @internal
 */
final class Week
{
    public static function resolveStart(?int $weekStartsOn): int
    {
        $start = $weekStartsOn ?? Defaults::weekStart();

        if ($start < 0 || $start > 6) {
            throw new InvalidArgumentException(
                'Week start must be between 0 (Sunday) and 6 (Saturday).',
            );
        }

        return $start;
    }

    /**
     * Number of days from the week start to the given weekday.
     */
    public static function offset(int $dayOfWeek, int $weekStartsOn): int
    {
        return ($dayOfWeek - $weekStartsOn + 7) % 7;
    }

    /**
     * @param  list<int>|null  $weekendDays
     * @return list<int>
     */
    public static function resolveWeekendDays(?array $weekendDays): array
    {
        if ($weekendDays === null) {
            return Defaults::weekendDays();
        }

        $resolved = [];

        foreach ($weekendDays as $day) {
            if ($day < 0 || $day > 6) {
                throw new InvalidArgumentException(
                    'Weekend days must be integers between 0 (Sunday) and 6 (Saturday).',
                );
            }

            $resolved[] = $day;
        }

        $resolved = array_values(array_unique($resolved));
        sort($resolved);

        return $resolved;
    }
}
