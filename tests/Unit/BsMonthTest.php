<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\BsMonth;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\InvalidLocaleException;
use Aansh\BikramSambat\Tests\TestCase;
use InvalidArgumentException;
use JsonException;

final class BsMonthTest extends TestCase
{
    public function test_baisakh_2082_grid_starts_on_sunday_with_leading_blanks(): void
    {
        $month = new BsMonth(2082, 1);

        $this->assertSame('2082-01', (string) $month);
        $this->assertSame(31, $month->daysInMonth);
        $this->assertSame('2082-01-01', (string) $month->firstDay());
        $this->assertSame('2082-01-31', (string) $month->lastDay());
        $this->assertSame(1, $month->firstWeekday());

        $weeks = $month->weeks();

        $this->assertCount(5, $weeks);

        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
        }

        $this->assertNull($weeks[0][0]);
        $this->assertSame('2082-01-01', (string) $weeks[0][1]);
        $this->assertSame('2082-01-06', (string) $weeks[0][6]);
        $this->assertSame('2082-01-28', (string) $weeks[4][0]);
        $this->assertSame('2082-01-31', (string) $weeks[4][3]);
        $this->assertNull($weeks[4][4]);
        $this->assertNull($weeks[4][6]);

        $dates = [];

        foreach ($weeks as $week) {
            foreach ($week as $cell) {
                if ($cell instanceof BsDate) {
                    $dates[] = (string) $cell;
                }
            }
        }

        $this->assertCount(31, $dates);
        $this->assertSame('2082-01-01', $dates[0]);
        $this->assertSame('2082-01-31', $dates[30]);
    }

    public function test_monday_week_start_shifts_the_grid(): void
    {
        $month = new BsMonth(2082, 1, 1);
        $weeks = $month->weeks();

        $this->assertCount(5, $weeks);
        $this->assertSame('2082-01-01', (string) $weeks[0][0]);
        $this->assertSame('2082-01-07', (string) $weeks[0][6]);
        $this->assertSame('2082-01-29', (string) $weeks[4][0]);
        $this->assertSame('2082-01-31', (string) $weeks[4][2]);
        $this->assertNull($weeks[4][3]);
        $this->assertNull($weeks[4][6]);
    }

    public function test_month_spanning_six_weeks(): void
    {
        $month = new BsMonth(2081, 12);
        $weeks = $month->weeks();

        $this->assertSame(31, $month->daysInMonth);
        $this->assertCount(6, $weeks);
        $this->assertNull($weeks[0][0]);
        $this->assertNull($weeks[0][4]);
        $this->assertSame('2081-12-01', (string) $weeks[0][5]);
        $this->assertSame('2081-12-02', (string) $weeks[0][6]);
        $this->assertSame('2081-12-31', (string) $weeks[5][0]);

        foreach ($weeks[5] as $index => $cell) {
            if ($index === 0) {
                $this->assertInstanceOf(BsDate::class, $cell);

                continue;
            }

            $this->assertNull($cell);
        }
    }

    public function test_fill_adjacent_replaces_blank_cells_with_real_dates(): void
    {
        $month = new BsMonth(2082, 1, 0, true);
        $weeks = $month->weeks();

        $this->assertCount(5, $weeks);

        $cells = [];

        foreach ($weeks as $week) {
            foreach ($week as $cell) {
                $this->assertInstanceOf(BsDate::class, $cell);
                $cells[] = $cell;
            }
        }

        $this->assertCount(35, $cells);
        $this->assertSame('2081-12-31', (string) $cells[0]);
        $this->assertSame('2082-01-01', (string) $cells[1]);
        $this->assertSame('2082-01-31', (string) $cells[31]);
        $this->assertSame('2082-02-01', (string) $cells[32]);
        $this->assertSame('2082-02-03', (string) $cells[34]);
    }

    public function test_fill_adjacent_throws_when_it_would_leave_the_supported_table(): void
    {
        try {
            (new BsMonth(2000, 1, 0, true))->weeks();
            $this->fail('Expected filling before BS 2000-01-01 to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertSame('The date falls outside the supported Bikram Sambat range.', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('The date falls outside the supported Bikram Sambat range.');

        (new BsMonth(2099, 12, 0, true))->weeks();
    }

    public function test_weekday_headers_follow_week_start_and_locale(): void
    {
        $month = new BsMonth(2082, 1);

        $this->assertSame(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], $month->weekdayNames('en'));
        $this->assertSame(['आइत', 'सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि'], $month->weekdayNames('ne'));
        $this->assertSame(
            ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            $month->weekdayNames('en', false),
        );
        $this->assertSame(
            ['आइतबार', 'सोमबार', 'मंगलबार', 'बुधबार', 'बिहिबार', 'शुक्रबार', 'शनिबार'],
            $month->weekdayNames('ne', false),
        );
        $this->assertSame(
            ['सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि', 'आइत'],
            (new BsMonth(2082, 1, 1))->weekdayNames('ne'),
        );
    }

    /**
     * @throws JsonException
     */
    public function test_to_array_and_json_serialization(): void
    {
        $month = new BsMonth(2082, 1);
        $data = $month->toArray('en');

        $this->assertSame([
            'year',
            'month',
            'month_name',
            'month_name_ne',
            'days_in_month',
            'first_day',
            'last_day',
            'week_starts_on',
            'fill_adjacent',
            'weekdays',
            'weeks',
        ], array_keys($data));

        $this->assertSame(2082, $data['year']);
        $this->assertSame(1, $data['month']);
        $this->assertSame('Baisakh', $data['month_name']);
        $this->assertSame('बैशाख', $data['month_name_ne']);
        $this->assertSame(31, $data['days_in_month']);
        $this->assertSame('2082-01-01', $data['first_day']);
        $this->assertSame('2082-01-31', $data['last_day']);
        $this->assertSame(0, $data['week_starts_on']);
        $this->assertFalse($data['fill_adjacent']);
        $this->assertSame(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], $data['weekdays']);
        $this->assertCount(5, $data['weeks']);
        $this->assertSame([null, '2082-01-01', '2082-01-02', '2082-01-03', '2082-01-04', '2082-01-05', '2082-01-06'], $data['weeks'][0]);
        $this->assertSame(['2082-01-28', '2082-01-29', '2082-01-30', '2082-01-31', null, null, null], $data['weeks'][4]);

        $nepali = $month->toArray('ne');

        $this->assertSame('बैशाख', $nepali['month_name']);
        $this->assertSame('बैशाख', $nepali['month_name_ne']);
        $this->assertSame(['आइत', 'सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि'], $nepali['weekdays']);

        $this->assertSame(
            ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            $month->toArray('en', false)['weekdays'],
        );

        $this->assertSame(
            $month->toArray(),
            json_decode(json_encode($month, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function test_to_array_uses_configured_locale_by_default(): void
    {
        config()->set('bikram-sambat.locale', 'ne');

        $data = (new BsMonth(2082, 1))->toArray();

        $this->assertSame('बैशाख', $data['month_name']);
        $this->assertSame(['आइत', 'सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि'], $data['weekdays']);
    }

    public function test_make_and_manager_use_configured_week_start(): void
    {
        config()->set('bikram-sambat.week_start', 1);

        $calendar = new BikramSambat;
        $month = BsMonth::make(2082, 1);
        $grid = $calendar->monthGrid(2082, 1);

        $this->assertSame(1, $month->weekStartsOn);
        $this->assertSame(1, $calendar->month(2082, 1)->weekStartsOn);
        $this->assertEquals($month->weeks(), $grid);
        $this->assertSame('2082-01-01', (string) $grid[0][0]);
        $this->assertSame(0, (new BsMonth(2082, 1))->weekStartsOn);
    }

    public function test_fill_adjacent_flag_is_exposed_without_changing_default_layout(): void
    {
        $calendar = new BikramSambat;
        $filled = $calendar->monthGrid(2082, 1, 0, true);

        $this->assertInstanceOf(BsDate::class, $filled[0][0]);
        $this->assertSame('2081-12-31', (string) $filled[0][0]);
        $this->assertSame('2082-02-03', (string) $filled[4][6]);

        $this->assertTrue((new BsMonth(2082, 1, 0, true))->toArray()['fill_adjacent']);
    }

    public function test_invalid_week_start_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Week start must be between 0 (Sunday) and 6 (Saturday).');

        new BsMonth(2082, 1, 7);
    }

    public function test_invalid_year_and_month_are_rejected(): void
    {
        try {
            new BsMonth(1999, 1);
            $this->fail('Expected BS year 1999 to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS year 1999 is outside the supported range 2000-2099.', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS month 13 is outside the range 1-12.');

        new BsMonth(2082, 13);
    }

    public function test_weekday_names_reject_unsupported_locales(): void
    {
        $this->expectException(InvalidLocaleException::class);

        (new BsMonth(2082, 1))->weekdayNames('fr');
    }
}
