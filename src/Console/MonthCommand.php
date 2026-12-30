<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Console;

use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\BsMonth;
use Aansh\BikramSambat\Internal\Numerals;
use Throwable;

final class MonthCommand extends CalendarCommand
{
    protected $signature = 'bikram-sambat:calendar
        {year : Bikram Sambat year (2000-2099)}
        {month : Bikram Sambat month (1-12)}
        {--week-start= : First weekday of the grid, 0 (Sunday) to 6 (Saturday)}
        {--fill : Fill leading and trailing cells with adjacent-month dates}
        {--locale= : Weekday header locale: en or ne}
        {--json : Print a machine-readable JSON document}';

    protected $description = 'Display a Bikram Sambat month as a calendar grid.';

    public function handle(): int
    {
        try {
            $year = $this->integerArgument($this->argument('year'), 'year');
            $month = $this->integerArgument($this->argument('month'), 'month');
            $weekStartsOn = $this->weekStartOption($this->option('week-start'));
            $locale = $this->resolveLocale($this->option('locale'));
            $fillAdjacent = $this->option('fill') === true;

            $calendar = new BikramSambat;
            $bsMonth = $calendar->month($year, $month, $weekStartsOn, $fillAdjacent);

            if ($this->option('json') === true) {
                $this->writeJson($this->payload($bsMonth, $locale));

                return self::SUCCESS;
            }

            $this->line(sprintf(
                '%s %s (%s)',
                $bsMonth->toArray($locale)['month_name'],
                Numerals::localize($year, $locale),
                Numerals::localize((string) $bsMonth, $locale),
            ));

            $rows = [];

            foreach ($bsMonth->weeks() as $week) {
                $row = [];

                foreach ($week as $date) {
                    $row[] = $this->cell($date, $bsMonth, $locale);
                }

                $rows[] = $row;
            }

            $this->table($bsMonth->weekdayNames($locale), $rows);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    private function cell(?BsDate $date, BsMonth $month, string $locale): string
    {
        if ($date === null) {
            return '';
        }

        if ($date->year === $month->year && $date->month === $month->month) {
            return Numerals::localize($date->day, $locale);
        }

        return Numerals::localize(sprintf('%d/%d', $date->month, $date->day), $locale);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(BsMonth $month, string $locale): array
    {
        $weeks = [];

        foreach ($month->weeks() as $week) {
            $cells = [];

            foreach ($week as $date) {
                if ($date === null) {
                    $cells[] = null;

                    continue;
                }

                $cells[] = [
                    'bs' => (string) $date,
                    'ad' => (string) $date->toAd(),
                    'day' => $date->day,
                    'in_month' => $date->year === $month->year && $date->month === $month->month,
                ];
            }

            $weeks[] = $cells;
        }

        return [
            'year' => $month->year,
            'month' => $month->month,
            'month_name' => $month->toArray($locale)['month_name'],
            'week_starts_on' => $month->weekStartsOn,
            'fill_adjacent' => $month->fillAdjacent,
            'locale' => $locale,
            'weekdays' => $month->weekdayNames($locale),
            'weeks' => $weeks,
        ];
    }
}
