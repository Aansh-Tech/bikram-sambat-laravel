<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Feature;

use Aansh\BikramSambat\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use JsonException;

final class CalendarCommandTest extends TestCase
{
    /**
     * @throws JsonException
     */
    public function test_calendar_command_emits_json(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--json' => true,
        ]);

        $this->assertSame(0, $exitCode);

        $payload = json_decode($this->artisanOutput(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(2082, $payload['year']);
        $this->assertSame(1, $payload['month']);
        $this->assertSame('Baisakh', $payload['month_name']);
        $this->assertSame(0, $payload['week_starts_on']);
        $this->assertFalse($payload['fill_adjacent']);
        $this->assertSame('en', $payload['locale']);
        $this->assertSame(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], $payload['weekdays']);
        $this->assertCount(5, $payload['weeks']);
        $this->assertCount(7, $payload['weeks'][0]);
        $this->assertNull($payload['weeks'][0][0]);
        $this->assertSame(
            ['bs' => '2082-01-01', 'ad' => '2025-04-14', 'day' => 1, 'in_month' => true],
            $payload['weeks'][0][1],
        );
        $this->assertSame(
            ['bs' => '2082-01-31', 'ad' => '2025-05-14', 'day' => 31, 'in_month' => true],
            $payload['weeks'][4][3],
        );
        $this->assertNull($payload['weeks'][4][4]);
        $this->assertNull($payload['weeks'][4][6]);
    }

    /**
     * @throws JsonException
     */
    public function test_calendar_command_supports_week_start_fill_and_nepali_headers(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--week-start' => '1',
            '--fill' => true,
            '--locale' => 'ne',
            '--json' => true,
        ]);

        $this->assertSame(0, $exitCode);

        $payload = json_decode($this->artisanOutput(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('बैशाख', $payload['month_name']);
        $this->assertSame(1, $payload['week_starts_on']);
        $this->assertTrue($payload['fill_adjacent']);
        $this->assertSame('ne', $payload['locale']);
        $this->assertSame(['सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि', 'आइत'], $payload['weekdays']);
        $this->assertCount(5, $payload['weeks']);
        $this->assertSame(
            ['bs' => '2082-01-01', 'ad' => '2025-04-14', 'day' => 1, 'in_month' => true],
            $payload['weeks'][0][0],
        );
        $this->assertSame(
            ['bs' => '2082-02-04', 'ad' => '2025-05-18', 'day' => 4, 'in_month' => false],
            $payload['weeks'][4][6],
        );

        foreach ($payload['weeks'] as $week) {
            $this->assertCount(7, $week);

            foreach ($week as $cell) {
                $this->assertIsArray($cell);
            }
        }
    }

    public function test_calendar_command_renders_a_human_readable_table(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
        ]);

        $this->assertSame(0, $exitCode);

        $output = $this->artisanOutput();

        $this->assertStringContainsString('Baisakh 2082 (2082-01)', $output);
        $this->assertStringContainsString('| Sun | Mon | Tue | Wed | Thu | Fri | Sat |', $output);
        $this->assertStringContainsString('|     | 1   | 2   | 3   | 4   | 5   | 6   |', $output);
        $this->assertStringContainsString('| 28  | 29  | 30  | 31  |     |     |     |', $output);
    }

    public function test_calendar_command_renders_nepali_headers_and_filled_adjacent_dates(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--week-start' => '1',
            '--fill' => true,
            '--locale' => 'ne',
        ]);

        $this->assertSame(0, $exitCode);

        $output = $this->artisanOutput();

        $this->assertStringContainsString('बैशाख २०८२ (२०८२-०१)', $output);
        $this->assertStringContainsString('सोम', $output);
        $this->assertStringContainsString('आइत', $output);
        $this->assertStringContainsString('२/१', $output);
        $this->assertStringContainsString('२/४', $output);
    }

    public function test_calendar_command_reports_invalid_year_month_and_arguments(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', ['year' => '1999', 'month' => '1']);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('BS year 1999 is outside the supported range 2000-2099.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:calendar', ['year' => '2082', 'month' => '13']);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('BS month 13 is outside the range 1-12.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:calendar', ['year' => 'abc', 'month' => '1']);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The year argument must be an integer.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:calendar', ['year' => '2082', 'month' => 'abc']);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The month argument must be an integer.', Artisan::output());
    }

    public function test_calendar_command_reports_invalid_week_start_and_locale(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--week-start' => '7',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString(
            'The --week-start option must be an integer between 0 (Sunday) and 6 (Saturday).',
            Artisan::output(),
        );

        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--week-start' => 'abc',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString(
            'The --week-start option must be an integer between 0 (Sunday) and 6 (Saturday).',
            Artisan::output(),
        );

        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2082',
            'month' => '1',
            '--locale' => 'fr',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Unsupported locale [fr]. Use [en] or [ne].', Artisan::output());
    }

    public function test_fill_at_the_start_of_the_table_fails_cleanly(): void
    {
        $exitCode = Artisan::call('bikram-sambat:calendar', [
            'year' => '2000',
            'month' => '1',
            '--fill' => true,
        ]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The date falls outside the supported Bikram Sambat range.', Artisan::output());
    }

    private function artisanOutput(): string
    {
        return str_replace(["\r\n", "\r"], "\n", trim(Artisan::output()));
    }
}
