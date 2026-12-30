<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\NepaliDateException;
use Aansh\BikramSambat\Internal\Calendar;
use Aansh\BikramSambat\Internal\DateFormatter;
use Aansh\BikramSambat\Internal\DateParser;
use Aansh\BikramSambat\Internal\Defaults;
use Aansh\BikramSambat\Internal\Gregorian;
use Aansh\BikramSambat\Internal\LocaleData;
use Aansh\BikramSambat\Internal\Numerals;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use JsonSerializable;
use Stringable;

/**
 * An immutable Gregorian (AD) calendar date inside the supported range.
 */
final readonly class AdDate implements JsonSerializable, Stringable
{
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {
        Calendar::assertValidAd($year, $month, $day);
    }

    public static function fromDateTime(DateTimeInterface $date): self
    {
        return new self(
            (int) $date->format('Y'),
            (int) $date->format('m'),
            (int) $date->format('d'),
        );
    }

    public static function fromTimestamp(int $timestamp, ?string $timezone = null): self
    {
        $zone = new DateTimeZone($timezone ?? Defaults::timezone());
        $date = (new DateTimeImmutable('@'.$timestamp))->setTimezone($zone);

        return self::fromDateTime($date);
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

    public function toBs(): BsDate
    {
        [$year, $month, $day] = Calendar::absoluteToBs($this->absoluteDay());

        return new BsDate($year, $month, $day);
    }

    public function format(?string $format = null, ?string $locale = null): string
    {
        return DateFormatter::formatAd($this, $format, $locale);
    }

    public function addDays(int $days): self
    {
        [$year, $month, $day] = Calendar::absoluteToAd($this->absoluteDay() + $days);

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
     * One-based day of the Gregorian year (1-366).
     */
    public function dayOfYear(): int
    {
        return Calendar::dayOfYearAd($this->year, $this->month, $this->day);
    }

    public function daysInMonth(): int
    {
        return Gregorian::daysInMonth($this->year, $this->month);
    }

    public function daysInYear(): int
    {
        return Gregorian::isLeapYear($this->year) ? 366 : 365;
    }

    public function toDateTimeImmutable(?string $timezone = null): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            (string) $this,
            new DateTimeZone($timezone ?? Defaults::timezone()),
        );

        if ($date === false) {
            throw new InvalidDateException(
                sprintf('Unable to build a DateTimeImmutable for [%s].', (string) $this),
                ['date' => (string) $this],
            );
        }

        return $date;
    }

    public function toTimestamp(?string $timezone = null): int
    {
        return $this->toDateTimeImmutable($timezone)->getTimestamp();
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        $dayOfWeek = $this->dayOfWeek();

        return [
            'calendar' => 'ad',
            'year' => $this->year,
            'month' => $this->month,
            'day' => $this->day,
            'iso' => (string) $this,
            'year_ne' => Numerals::toNepali(sprintf('%04d', $this->year)),
            'month_ne' => Numerals::toNepali(sprintf('%02d', $this->month)),
            'day_ne' => Numerals::toNepali(sprintf('%02d', $this->day)),
            'month_name' => LocaleData::adMonth($this->month, 'en'),
            'month_name_ne' => LocaleData::adMonth($this->month, 'ne'),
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
        return Calendar::adToAbsolute($this->year, $this->month, $this->day);
    }
}
