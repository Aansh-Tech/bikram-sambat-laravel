<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Console;

use Aansh\BikramSambat\BikramSambat;
use InvalidArgumentException;
use Throwable;

final class RangeCommand extends CalendarCommand
{
    protected $signature = 'bikram-sambat:range
        {from : First date of the range}
        {until : Last date of the range}
        {--from-calendar=ad : Calendar of the range boundaries: ad or bs}
        {--to-calendar= : Calendar to convert into: ad or bs (defaults to the other calendar)}
        {--format= : Output format (defaults to the package configuration)}
        {--locale= : Output locale: en or ne}
        {--limit=366 : Maximum number of days in the range}
        {--json : Print a machine-readable JSON document}';

    protected $description = 'Convert every day in a date range from one calendar to the other.';

    public function handle(): int
    {
        try {
            $from = $this->stringArgument($this->argument('from'), 'from');
            $until = $this->stringArgument($this->argument('until'), 'until');
            $fromCalendar = $this->calendarOption($this->option('from-calendar'), 'from-calendar');
            $toCalendar = $this->targetCalendar($fromCalendar, $this->option('to-calendar'), 'to-calendar');
            $format = $this->resolveFormat($this->option('format'));
            $locale = $this->resolveLocale($this->option('locale'));
            $limit = $this->limitOption($this->option('limit') ?? 366);

            $calendar = new BikramSambat;

            if ($fromCalendar === 'ad') {
                $start = $calendar->fromAd($from);
                $end = $calendar->fromAd($until);
            } else {
                $start = $calendar->fromBs($from)->toAd();
                $end = $calendar->fromBs($until)->toAd();
            }

            $difference = $end->diffInDays($start);

            if ($difference < 0) {
                throw new InvalidArgumentException('The from date must be on or before the until date.');
            }

            $totalDays = $difference + 1;

            if ($totalDays > $limit) {
                throw new InvalidArgumentException(
                    "The range spans {$totalDays} days, which exceeds the limit of {$limit}. Use --limit to raise it.",
                );
            }

            $items = [];

            for ($offset = 0; $offset < $totalDays; $offset++) {
                $ad = $start->addDays($offset);
                $bs = $ad->toBs();

                if ($fromCalendar === 'ad') {
                    $inputDate = (string) $ad;
                } else {
                    $inputDate = (string) $bs;
                }

                if ($toCalendar === 'ad') {
                    $outputDate = (string) $ad;
                    $formatted = $ad->format($format, $locale);
                } else {
                    $outputDate = (string) $bs;
                    $formatted = $bs->format($format, $locale);
                }

                $items[] = [
                    'input' => $inputDate,
                    'output' => $outputDate,
                    'formatted' => $formatted,
                ];
            }

            if ($this->option('json') === true) {
                $this->writeJson([
                    'range' => [
                        'from' => ['calendar' => $fromCalendar, 'date' => $from],
                        'until' => ['calendar' => $fromCalendar, 'date' => $until],
                        'to_calendar' => $toCalendar,
                    ],
                    'format' => $format,
                    'locale' => $locale,
                    'count' => count($items),
                    'items' => $items,
                ]);

                return self::SUCCESS;
            }

            foreach ($items as $item) {
                $this->line("{$item['input']} -> {$item['output']} | {$item['formatted']}");
            }

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
