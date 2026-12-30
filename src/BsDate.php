<?php

declare(strict_types=1);

namespace Aansh\BikramSambat;

use Aansh\BikramSambat\Exceptions\InvalidFormatException;
use Aansh\BikramSambat\Exceptions\NepaliDateException;
use Aansh\BikramSambat\Internal\Calendar;
use Aansh\BikramSambat\Internal\DateFormatter;
use Aansh\BikramSambat\Internal\DateParser;
use Aansh\BikramSambat\Internal\LocaleData;
use Aansh\BikramSambat\Internal\Numerals;
use Aansh\BikramSambat\Internal\RelativeTime;
use Aansh\BikramSambat\Internal\Week;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTimeInterface;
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

    public static function fromString(string $value, string $format = 'Y-m-d'): self
    {
        [$year, $month, $day] = DateParser::parse($value, $format);

        return new self($year, $month, $day);
    }

    public static function tryFromString(string $value, string $format = 'Y-m-d'): ?self
    {
        try {
            return self::fromString($value, $format);
        } catch (NepaliDateException) {
            return null;
        }
    }

    public static function fromCarbon(DateTimeInterface $date): self
    {
        return AdDate::fromDateTime($date)->toBs();
    }

    public function toAd(): AdDate
    {
        [$year, $month, $day] = Calendar::absoluteToAd($this->absoluteDay());

        return new AdDate($year, $month, $day);
    }

    public function toCarbon(?string $timezone = null): Carbon
    {
        return Carbon::instance($this->toAd()->toDateTimeImmutable($timezone));
    }

    public function toCarbonImmutable(?string $timezone = null): CarbonImmutable
    {
        return CarbonImmutable::instance($this->toAd()->toDateTimeImmutable($timezone));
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
     * Human-readable difference between this date and another calendar date.
     *
     * Dates are compared in whole days. A null comparison date means today in
     * the configured timezone. Negative differences read "ago" / "अघि";
     * positive differences read "from now" / "पछि".
     */
    public function diffForHumans(BsDate|AdDate|null $other = null, ?string $locale = null): string
    {
        $comparison = match (true) {
            $other === null => (new BikramSambat)->today()->toBs(),
            $other instanceof AdDate => $other->toBs(),
            default => $other,
        };

        return RelativeTime::days($this->diffInDays($comparison), LocaleData::normalizeLocale($locale));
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
     * First day of the week containing this date. Week start defaults to the
     * configured week_start (Sunday unless changed).
     */
    public function startOfWeek(?int $weekStartsOn = null): self
    {
        $start = Week::resolveStart($weekStartsOn);
        $offset = Week::offset($this->dayOfWeek(), $start);

        return $this->subDays($offset);
    }

    /**
     * Last day of the week containing this date.
     */
    public function endOfWeek(?int $weekStartsOn = null): self
    {
        $start = Week::resolveStart($weekStartsOn);
        $offset = Week::offset($this->dayOfWeek(), $start);

        return $this->addDays(6 - $offset);
    }

    /**
     * @param  list<int>|null  $weekendDays  Weekday numbers (0 = Sunday); null uses configured weekend_days
     */
    public function isWeekend(?array $weekendDays = null): bool
    {
        return in_array($this->dayOfWeek(), Week::resolveWeekendDays($weekendDays), true);
    }

    public function startOfMonth(): self
    {
        return new self($this->year, $this->month, 1);
    }

    public function endOfMonth(): self
    {
        return new self($this->year, $this->month, $this->daysInMonth());
    }

    public function startOfYear(): self
    {
        return new self($this->year, 1, 1);
    }

    public function endOfYear(): self
    {
        return new self($this->year, 12, Calendar::bsMonthLength($this->year, 12));
    }

    /**
     * BS year in which the fiscal year containing this date begins.
     *
     * Nepal's fiscal year starts on Shrawan 1 (month 4), so Baisakh through
     * Asar belong to the fiscal year that started in the previous BS year.
     */
    public function fiscalYearStartYear(): int
    {
        return $this->month >= 4 ? $this->year : $this->year - 1;
    }

    /**
     * Fiscal year label in the conventional "start/end" form, for example
     * "2082/83". The end year is always the two-digit year after the start.
     */
    public function fiscalYear(): string
    {
        return self::formatFiscalYear($this->fiscalYearStartYear());
    }

    /**
     * Fiscal quarter: 1 (Shrawan-Ashwin), 2 (Kartik-Poush),
     * 3 (Magh-Chaitra), 4 (Baisakh-Asar).
     */
    public function fiscalQuarter(): int
    {
        return intdiv((($this->month - 4 + 12) % 12), 3) + 1;
    }

    public function startOfFiscalYear(): self
    {
        return new self($this->fiscalYearStartYear(), 4, 1);
    }

    public function endOfFiscalYear(): self
    {
        return (new self($this->fiscalYearStartYear() + 1, 3, 1))->endOfMonth();
    }

    public function isInFiscalYear(string $fiscalYear): bool
    {
        return $this->fiscalYear() === self::normalizeFiscalYearLabel($fiscalYear);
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

    private static function formatFiscalYear(int $startYear): string
    {
        return sprintf('%d/%02d', $startYear, ($startYear + 1) % 100);
    }

    private static function normalizeFiscalYearLabel(string $fiscalYear): string
    {
        $trimmed = trim($fiscalYear);

        if (preg_match('/\A(\d{4})\/(\d{2}|\d{4})\z/', $trimmed, $matches) !== 1) {
            throw new InvalidFormatException(
                "Invalid fiscal year label [{$fiscalYear}]. Use a label such as [2082/83].",
                ['fiscal_year' => $fiscalYear],
            );
        }

        $startYear = (int) $matches[1];
        $expectedEndYear = $startYear + 1;
        $endText = $matches[2];
        $validEnd = strlen($endText) === 4
            ? (int) $endText === $expectedEndYear
            : (int) $endText === $expectedEndYear % 100;

        if (! $validEnd) {
            throw new InvalidFormatException(
                "Invalid fiscal year label [{$fiscalYear}]. The end year must immediately follow the start year.",
                ['fiscal_year' => $fiscalYear],
            );
        }

        return self::formatFiscalYear($startYear);
    }

    private function absoluteDay(): int
    {
        return Calendar::bsToAbsolute($this->year, $this->month, $this->day);
    }
}
