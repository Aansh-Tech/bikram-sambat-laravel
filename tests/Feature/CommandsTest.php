<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Feature;

use Aansh\BikramSambat\Tests\TestCase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use JsonException;

final class CommandsTest extends TestCase
{
    public function test_convert_command_outputs_ad_to_bs_by_default(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', ['date' => '1996-04-22']);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "1996-04-22 (AD) -> 2053-01-10 (BS)\nFormatted: 2053-01-10",
            $this->artisanOutput(),
        );
    }

    public function test_convert_command_supports_format_and_locale_options(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '1996-04-22',
            '--format' => 'l, j F Y',
            '--locale' => 'ne',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "1996-04-22 (AD) -> 2053-01-10 (BS)\nFormatted: सोमबार, १० बैशाख २०५३",
            $this->artisanOutput(),
        );
    }

    public function test_convert_command_converts_bs_to_ad_with_custom_input_format(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '01/01/2080',
            '--from' => 'bs',
            '--input-format' => 'd/m/Y',
            '--format' => 'l, jS F Y',
            '--locale' => 'en',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "2080-01-01 (BS) -> 2023-04-14 (AD)\nFormatted: Friday, 14th April 2023",
            $this->artisanOutput(),
        );
    }

    public function test_convert_command_accepts_calendar_aliases(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '2080-01-01',
            '--from' => 'nepali',
            '--to' => 'gregorian',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('2080-01-01 (BS) -> 2023-04-14 (AD)', Artisan::output());
    }

    /**
     * @throws JsonException
     */
    public function test_convert_command_emits_json(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '1996-04-22',
            '--to' => 'bs',
            '--format' => 'l, j F Y',
            '--locale' => 'en',
            '--json' => true,
        ]);

        $this->assertSame(0, $exitCode);

        $payload = json_decode($this->artisanOutput(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'input' => ['calendar' => 'ad', 'date' => '1996-04-22'],
            'output' => [
                'calendar' => 'bs',
                'date' => '2053-01-10',
                'formatted' => 'Monday, 10 Baisakh 2053',
            ],
            'format' => 'l, j F Y',
            'locale' => 'en',
        ], $payload);
    }

    public function test_convert_command_reports_invalid_dates_and_options(): void
    {
        $exitCode = Artisan::call('bikram-sambat:convert', ['date' => '2023-02-29']);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('2023-02-29 is not a valid AD date.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '1996-04-22',
            '--from' => 'ad',
            '--to' => 'ad',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The input and output calendars must be different.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '1996-04-22',
            '--from' => 'xx',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Invalid --from value [xx]. Use [ad] or [bs].', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:convert', [
            'date' => '1996-04-22',
            '--locale' => 'fr',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Unsupported locale [fr]. Use [en] or [ne].', Artisan::output());
    }

    public function test_today_command_shows_both_calendars_in_the_application_timezone(): void
    {
        Carbon::setTestNow(Carbon::create(1996, 4, 22, 20, 0, 0, 'UTC'));

        $exitCode = Artisan::call('bikram-sambat:today', [
            '--format' => 'l, j F Y',
            '--locale' => 'en',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "AD 1996-04-22 | Monday, 22 April 1996\nBS 2053-01-10 | Monday, 10 Baisakh 2053",
            $this->artisanOutput(),
        );
    }

    public function test_today_command_supports_a_timezone_override_and_nepali_locale(): void
    {
        Carbon::setTestNow(Carbon::create(1996, 4, 22, 20, 0, 0, 'UTC'));

        $exitCode = Artisan::call('bikram-sambat:today', [
            '--timezone' => 'Asia/Kathmandu',
            '--format' => 'Y-m-d',
            '--locale' => 'ne',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "AD 1996-04-23 | १९९६-०४-२३\nBS 2053-01-11 | २०५३-०१-११",
            $this->artisanOutput(),
        );
    }

    /**
     * @throws JsonException
     */
    public function test_today_command_emits_json(): void
    {
        Carbon::setTestNow(Carbon::create(1996, 4, 22, 20, 0, 0, 'UTC'));

        $exitCode = Artisan::call('bikram-sambat:today', ['--json' => true]);

        $this->assertSame(0, $exitCode);

        $payload = json_decode($this->artisanOutput(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'timezone' => 'UTC',
            'format' => 'Y-m-d',
            'locale' => 'en',
            'ad' => ['date' => '1996-04-22', 'formatted' => '1996-04-22'],
            'bs' => ['date' => '2053-01-10', 'formatted' => '2053-01-10'],
        ], $payload);
    }

    public function test_today_command_fails_for_an_unknown_timezone(): void
    {
        $exitCode = Artisan::call('bikram-sambat:today', ['--timezone' => 'Mars/Olympus']);

        $this->assertSame(1, $exitCode);
        $this->assertNotSame('', $this->artisanOutput());
    }

    public function test_range_command_lists_bs_to_ad_conversions(): void
    {
        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-01',
            'until' => '2080-01-03',
            '--from-calendar' => 'bs',
            '--to-calendar' => 'ad',
            '--format' => 'l, j F Y',
            '--locale' => 'en',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "2080-01-01 -> 2023-04-14 | Friday, 14 April 2023\n"
            ."2080-01-02 -> 2023-04-15 | Saturday, 15 April 2023\n"
            .'2080-01-03 -> 2023-04-16 | Sunday, 16 April 2023',
            $this->artisanOutput(),
        );
    }

    public function test_range_command_defaults_to_the_other_calendar(): void
    {
        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2023-04-14',
            'until' => '2023-04-15',
        ]);

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            "2023-04-14 -> 2080-01-01 | 2080-01-01\n2023-04-15 -> 2080-01-02 | 2080-01-02",
            $this->artisanOutput(),
        );
    }

    /**
     * @throws JsonException
     */
    public function test_range_command_emits_json(): void
    {
        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-30',
            'until' => '2080-02-01',
            '--from-calendar' => 'bs',
            '--to-calendar' => 'ad',
            '--format' => 'Y-m-d',
            '--locale' => 'en',
            '--json' => true,
        ]);

        $this->assertSame(0, $exitCode);

        $payload = json_decode($this->artisanOutput(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame([
            'range' => [
                'from' => ['calendar' => 'bs', 'date' => '2080-01-30'],
                'until' => ['calendar' => 'bs', 'date' => '2080-02-01'],
                'to_calendar' => 'ad',
            ],
            'format' => 'Y-m-d',
            'locale' => 'en',
            'count' => 3,
            'items' => [
                ['input' => '2080-01-30', 'output' => '2023-05-13', 'formatted' => '2023-05-13'],
                ['input' => '2080-01-31', 'output' => '2023-05-14', 'formatted' => '2023-05-14'],
                ['input' => '2080-02-01', 'output' => '2023-05-15', 'formatted' => '2023-05-15'],
            ],
        ], $payload);
    }

    public function test_range_command_reports_invalid_ranges(): void
    {
        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-03',
            'until' => '2080-01-01',
            '--from-calendar' => 'bs',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The from date must be on or before the until date.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-01',
            'until' => '2080-01-05',
            '--from-calendar' => 'bs',
            '--limit' => '3',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The range spans 5 days, which exceeds the limit of 3. Use --limit to raise it.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-01',
            'until' => '2080-01-02',
            '--from-calendar' => 'bs',
            '--limit' => '0',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The --limit option must be a positive integer.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-01',
            'until' => '2080-01-02',
            '--from-calendar' => 'bs',
            '--to-calendar' => 'bs',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The input and output calendars must be different.', Artisan::output());

        $exitCode = Artisan::call('bikram-sambat:range', [
            'from' => '2080-01-01',
            'until' => '2080-01-02',
            '--from-calendar' => 'bs',
            '--limit' => 'many',
        ]);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The --limit option must be a positive integer.', Artisan::output());
    }

    private function artisanOutput(): string
    {
        return str_replace(["\r\n", "\r"], "\n", trim(Artisan::output()));
    }
}
