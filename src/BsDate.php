<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Exceptions\NepaliDateException;
use Aansh\BikramSambat\Internal\Calendar;
use Aansh\BikramSambat\Internal\DateFormatter;
use Aansh\BikramSambat\Internal\DateParser;
use Aansh\BikramSambat\Internal\LocaleData;
use Aansh\BikramSambat\Internal\Numerals;
use JsonSerializable;
use Stringable;

/**
 * An immutable Bikram Sambat (BS) calendar date inside the supported range.
 */
final readonly class BsDate implements JsonSerializable, Stringable
{
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {
        Calendar::assertValidBs($year, $month, $day);
    }

    public static function tryFromString(string $value, string $format = 'Y-m-d'): ?self
    {
        try {
            [$year, $month, $day] = DateParser::parse($value, $format);

            return new self($year, $month, $day);
        } catch (NepaliDateException) {
            return null;
        }
    }

    public function toAd(): AdDate
    {
        [$year, $month, $day] = Calendar::absoluteToAd($this->absoluteDay());

        return new AdDate($year, $month, $day);
    }

    public function format(?string $format = null, ?string $locale = null): string
    {
        return DateFormatter::formatBs($this, $format, $locale);
    }

    public function addDays(int $days): self
    {
        [$year, $month, $day] = Calendar::absoluteToBs($this->absoluteDay() + $days);

        return new self($year, $month, $day);
    }

    public function subDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    /**
     * Whole days from $other to this date; negative when this date is earlier.
     */
    public function diffInDays(self $other): int
    {
        return $this->absoluteDay() - $other->absoluteDay();
    }

    /**
     * Sunday is 0 and Saturday is 6.
     */
    public function dayOfWeek(): int
    {
        return Calendar::weekdayFromAbsolute($this->absoluteDay());
    }

    /**
     * One-based day of the Bikram Sambat year (1-366).
     */
    public function dayOfYear(): int
    {
        return Calendar::dayOfYearBs($this->year, $this->month, $this->day);
    }

    public function daysInMonth(): int
    {
        return Calendar::bsMonthLength($this->year, $this->month);
    }

    public function daysInYear(): int
    {
        return Calendar::bsYearLength($this->year);
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $dayOfWeek = $this->dayOfWeek();

        return [
            'calendar' => 'bs',
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'iso' => (string) $this,
            'year_ne' => Numerals::toNepali(sprintf('%04d', $this->year)),
            'month_ne' => Numerals::toNepali(sprintf('%02d', $this->month)),
            'day_ne' => Numerals::toNepali(sprintf('%02d', $this->day)),
            'month_name' => LocaleData::bsMonth($this->month, 'en'),
            'month_name_ne' => LocaleData::bsMonth($this->month, 'ne'),
            'weekday' => LocaleData::weekday($dayOfWeek, 'en'),
            'weekday_ne' => LocaleData::weekday($dayOfWeek, 'ne'),
            'day_of_week' => $dayOfWeek,
            'day_of_year' => $this->dayOfYear(),
            'days_in_month' => $this->daysInMonth(),
            'days_in_year' => $this->daysInYear(),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    private function absoluteDay(): int
    {
        return Calendar::bsToAbsolute($this->year, $this->month, $this->day);
    }
}
