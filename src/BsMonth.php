<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Internal\Calendar;
use Aansh\BikramSambat\Internal\LocaleData;
use Aansh\BikramSambat\Internal\Week;
use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * A Bikram Sambat month laid out as calendar weeks.
 *
 * Weekdays use 0 (Sunday) through 6 (Saturday). Each week has exactly seven
 * cells; cells outside the month are null unless fillAdjacent is enabled.
 */
final readonly class BsMonth implements JsonSerializable, Stringable
{
    public int $daysInMonth;

    public function __construct(
        public int $year,
        public int $month,
        public int $weekStartsOn = 0,
        public bool $fillAdjacent = false,
    ) {
        if ($weekStartsOn < 0 || $weekStartsOn > 6) {
            throw new InvalidArgumentException(
                'Week start must be between 0 (Sunday) and 6 (Saturday).',
            );
        }

        $this->daysInMonth = Calendar::bsMonthLength($year, $month);
    }

    /**
     * Build a month using the configured week_start when none is supplied.
     */
    public static function make(
        int $year,
        int $month,
        ?int $weekStartsOn = null,
        bool $fillAdjacent = false,
    ): self {
        return new self($year, $month, Week::resolveStart($weekStartsOn), $fillAdjacent);
    }

    public function firstDay(): BsDate
    {
        return new BsDate($this->year, $this->month, 1);
    }

    public function lastDay(): BsDate
    {
        return new BsDate($this->year, $this->month, $this->daysInMonth);
    }

    /**
     * Weekday number of the first day of the month (0 = Sunday).
     */
    public function firstWeekday(): int
    {
        return $this->firstDay()->dayOfWeek();
    }

    /**
     * Weekday column headers in grid order for the requested locale.
     *
     * @return list<string>
     */
    public function weekdayNames(?string $locale = null, bool $short = true): array
    {
        $resolvedLocale = LocaleData::normalizeLocale($locale);
        $names = [];

        for ($column = 0; $column < 7; $column++) {
            $dayOfWeek = ($this->weekStartsOn + $column) % 7;
            $names[] = $short
                ? LocaleData::weekdayShort($dayOfWeek, $resolvedLocale)
                : LocaleData::weekday($dayOfWeek, $resolvedLocale);
        }

        return $names;
    }

    /**
     * Calendar rows, each containing seven cells.
     *
     * @return list<list<BsDate|null>>
     */
    public function weeks(): array
    {
        $first = $this->firstDay();
        $leading = Week::offset($first->dayOfWeek(), $this->weekStartsOn);
        $cells = [];

        if ($this->fillAdjacent) {
            for ($offset = $leading; $offset > 0; $offset--) {
                $cells[] = $first->subDays($offset);
            }
        } else {
            for ($offset = 0; $offset < $leading; $offset++) {
                $cells[] = null;
            }
        }

        for ($day = 1; $day <= $this->daysInMonth; $day++) {
            $cells[] = new BsDate($this->year, $this->month, $day);
        }

        $trailing = (7 - count($cells) % 7) % 7;
        $last = $this->lastDay();

        for ($offset = 1; $offset <= $trailing; $offset++) {
            $cells[] = $this->fillAdjacent ? $last->addDays($offset) : null;
        }

        $weeks = [];
        $week = [];

        foreach ($cells as $cell) {
            $week[] = $cell;

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        return $weeks;
    }

    /**
     * @return array{
     *     year: int,
     *     month: int,
     *     month_name: string,
     *     month_name_ne: string,
     *     days_in_month: int,
     *     first_day: string,
     *     last_day: string,
     *     week_starts_on: int,
     *     fill_adjacent: bool,
     *     weekdays: list<string>,
     *     weeks: list<list<string|null>>
     * }
     */
    public function toArray(?string $locale = null, bool $shortWeekdays = true): array
    {
        $resolvedLocale = LocaleData::normalizeLocale($locale);
        $weeks = [];

        foreach ($this->weeks() as $week) {
            $row = [];

            foreach ($week as $date) {
                $row[] = $date === null ? null : (string) $date;
            }

            $weeks[] = $row;
        }

        return [
            'year' => $this->year,
            'month' => $this->month,
            'month_name' => LocaleData::bsMonth($this->month, $resolvedLocale),
            'month_name_ne' => LocaleData::bsMonth($this->month, 'ne'),
            'days_in_month' => $this->daysInMonth,
            'first_day' => (string) $this->firstDay(),
            'last_day' => (string) $this->lastDay(),
            'week_starts_on' => $this->weekStartsOn,
            'fill_adjacent' => $this->fillAdjacent,
            'weekdays' => $this->weekdayNames($resolvedLocale, $shortWeekdays),
            'weeks' => $weeks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->month);
    }
}
