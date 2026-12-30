<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Console;

use Aansh\BikramSambat\BikramSambat;
use Throwable;

final class ConvertCommand extends CalendarCommand
{
    protected $signature = 'bikram-sambat:convert
        {date : Date to convert}
        {--from=ad : Calendar of the input date: ad or bs}
        {--to= : Calendar of the output date: ad or bs (defaults to the other calendar)}
        {--input-format=Y-m-d : Format used to read the input date}
        {--format= : Output format (defaults to the package configuration)}
        {--locale= : Output locale: en or ne}
        {--json : Print a machine-readable JSON document}';

    protected $description = 'Convert a date between the Gregorian (AD) and Bikram Sambat (BS) calendars.';

    public function handle(): int
    {
        try {
            $date = $this->stringArgument($this->argument('date'), 'date');
            $inputCalendar = $this->calendarOption($this->option('from'), 'from');
            $outputCalendar = $this->targetCalendar($inputCalendar, $this->option('to'), 'to');
            $inputFormat = $this->stringOption($this->option('input-format'), 'input-format', 'Y-m-d');
            $format = $this->resolveFormat($this->option('format'));
            $locale = $this->resolveLocale($this->option('locale'));

            $calendar = new BikramSambat;

            if ($inputCalendar === 'ad') {
                $source = $calendar->fromAd($date, $inputFormat);
                $target = $source->toBs();
            } else {
                $source = $calendar->fromBs($date, $inputFormat);
                $target = $source->toAd();
            }

            $formatted = $target->format($format, $locale);

            if ($this->option('json') === true) {
                $this->writeJson([
                    'input' => [
                        'calendar' => $inputCalendar,
                        'date' => (string) $source,
                    ],
                    'output' => [
                        'calendar' => $outputCalendar,
                        'date' => (string) $target,
                        'formatted' => $formatted,
                    ],
                    'format' => $format,
                    'locale' => $locale,
                ]);

                return self::SUCCESS;
            }

            $this->line(sprintf(
                '%s (%s) -> %s (%s)',
                (string) $source,
                strtoupper($inputCalendar),
                (string) $target,
                strtoupper($outputCalendar),
            ));
            $this->line('Formatted: '.$formatted);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
