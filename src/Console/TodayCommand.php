<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Console;

use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\Internal\Defaults;
use Throwable;

final class TodayCommand extends CalendarCommand
{
    protected $signature = 'bikram-sambat:today
        {--timezone= : Timezone used to determine today (defaults to the package or application timezone)}
        {--format= : Output format (defaults to the package configuration)}
        {--locale= : Output locale: en or ne}
        {--json : Print a machine-readable JSON document}';

    protected $description = "Show today's date in both the Gregorian (AD) and Bikram Sambat (BS) calendars.";

    public function handle(): int
    {
        try {
            $timezone = $this->optionalStringOption($this->option('timezone')) ?? Defaults::timezone();
            $format = $this->resolveFormat($this->option('format'));
            $locale = $this->resolveLocale($this->option('locale'));

            $calendar = new BikramSambat;
            $ad = $calendar->today($timezone);
            $bs = $ad->toBs();

            $adFormatted = $ad->format($format, $locale);
            $bsFormatted = $bs->format($format, $locale);

            if ($this->option('json') === true) {
                $this->writeJson([
                    'timezone' => $timezone,
                    'format' => $format,
                    'locale' => $locale,
                    'ad' => [
                        'date' => (string) $ad,
                        'formatted' => $adFormatted,
                    ],
                    'bs' => [
                        'date' => (string) $bs,
                        'formatted' => $bsFormatted,
                    ],
                ]);

                return self::SUCCESS;
            }

            $this->line(sprintf('AD %s | %s', (string) $ad, $adFormatted));
            $this->line(sprintf('BS %s | %s', (string) $bs, $bsFormatted));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
