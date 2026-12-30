<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Tests\TestCase;
use Carbon\Carbon;
use JsonException;

final class ValueObjectTest extends TestCase
{
    public function test_bs_date_serializes_all_components(): void
    {
        $date = new BsDate(2053, 1, 10);

        $this->assertSame([
            'calendar' => 'bs',
            'year' => 2053,
            'month' => 1,
            'day' => 10,
            'iso' => '2053-01-10',
            'year_ne' => '२०५३',
            'month_ne' => '०१',
            'day_ne' => '१०',
            'month_name' => 'Baisakh',
            'month_name_ne' => 'बैशाख',
            'weekday' => 'Monday',
            'weekday_ne' => 'सोमबार',
            'day_of_week' => 1,
            'day_of_year' => 10,
            'days_in_month' => 31,
            'days_in_year' => 365,
        ], $date->toArray());
    }

    public function test_ad_date_serializes_all_components(): void
    {
        $date = new AdDate(1996, 4, 22);

        $this->assertSame([
            'calendar' => 'ad',
            'year' => 1996,
            'month' => 4,
            'day' => 22,
            'iso' => '1996-04-22',
            'year_ne' => '१९९६',
            'month_ne' => '०४',
            'day_ne' => '२२',
            'month_name' => 'April',
            'month_name_ne' => 'अप्रिल',
            'weekday' => 'Monday',
            'weekday_ne' => 'सोमबार',
            'day_of_week' => 1,
            'day_of_year' => 113,
            'days_in_month' => 30,
            'days_in_year' => 366,
        ], $date->toArray());
    }

    /**
     * @throws JsonException
     */
    public function test_dates_json_serialize_to_their_array_shape(): void
    {
        $bs = new BsDate(2080, 1, 1);
        $ad = new AdDate(2023, 4, 14);

        $this->assertSame(
            $bs->toArray(),
            json_decode(json_encode($bs, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->assertSame(
            $ad->toArray(),
            json_decode(json_encode($ad, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function test_string_casting_returns_iso_dates(): void
    {
        $this->assertSame('2053-01-10', (string) new BsDate(2053, 1, 10));
        $this->assertSame('1996-04-22', (string) new AdDate(1996, 4, 22));
    }

    public function test_bs_dates_add_and_subtract_days(): void
    {
        $newYear = new BsDate(2081, 1, 1);

        $this->assertSame('2080-12-30', (string) $newYear->subDays(1));
        $this->assertSame('2081-01-01', (string) (new BsDate(2080, 12, 30))->addDays(1));
        $this->assertSame('2081-03-01', (string) (new BsDate(2081, 2, 32))->addDays(1));
        $this->assertSame('2081-02-32', (string) (new BsDate(2081, 3, 1))->subDays(1));
        $this->assertSame('2080-12-30', (string) (new BsDate(2081, 1, 1))->addDays(-1));
        $this->assertEquals($newYear, $newYear->addDays(0));
    }

    public function test_ad_dates_add_and_subtract_days_across_month_and_year_boundaries(): void
    {
        $this->assertSame('2024-02-29', (string) (new AdDate(2024, 2, 28))->addDays(1));
        $this->assertSame('2024-03-01', (string) (new AdDate(2024, 2, 29))->addDays(1));
        $this->assertSame('2023-12-31', (string) (new AdDate(2024, 1, 1))->subDays(1));
        $this->assertSame('2024-04-13', (string) (new AdDate(2023, 4, 14))->addDays(365));
    }

    public function test_adding_days_beyond_the_supported_range_fails(): void
    {
        try {
            (new AdDate(1943, 4, 14))->subDays(1);
            $this->fail('Expected the lower AD boundary to be enforced.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('outside the supported range', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('The date falls outside the supported Bikram Sambat range.');

        (new BsDate(2099, 12, 30))->addDays(1);
    }

    public function test_day_differences_are_signed_and_match_across_calendars(): void
    {
        $later = new AdDate(2024, 1, 10);
        $earlier = new AdDate(2024, 1, 1);

        $this->assertSame(9, $later->diffInDays($earlier));
        $this->assertSame(-9, $earlier->diffInDays($later));
        $this->assertSame(0, $later->diffInDays(new AdDate(2024, 1, 10)));

        $bsLater = new BsDate(2081, 1, 1);
        $bsEarlier = new BsDate(2080, 1, 1);

        $this->assertSame(365, $bsLater->diffInDays($bsEarlier));
        $this->assertSame($bsLater->diffInDays($bsEarlier), $bsLater->toAd()->diffInDays($bsEarlier->toAd()));
    }

    public function test_date_facts_for_bs_dates(): void
    {
        $date = new BsDate(2081, 2, 32);

        $this->assertSame(5, $date->dayOfWeek());
        $this->assertSame(63, $date->dayOfYear());
        $this->assertSame(32, $date->daysInMonth());
        $this->assertSame(366, $date->daysInYear());
    }

    public function test_date_facts_for_ad_dates(): void
    {
        $date = new AdDate(2024, 6, 14);

        $this->assertSame(5, $date->dayOfWeek());
        $this->assertSame(166, $date->dayOfYear());
        $this->assertSame(30, $date->daysInMonth());
        $this->assertSame(366, $date->daysInYear());
    }

    public function test_ad_dates_convert_to_datetime_objects_in_the_requested_timezone(): void
    {
        $date = new AdDate(1996, 4, 22);
        $dateTime = $date->toDateTimeImmutable('Asia/Kathmandu');

        $this->assertSame('1996-04-22 00:00:00 +05:45', $dateTime->format('Y-m-d H:i:s P'));
        $this->assertSame(
            Carbon::create(1996, 4, 22, 0, 0, 0, 'Asia/Kathmandu')->getTimestamp(),
            $date->toTimestamp('Asia/Kathmandu'),
        );
    }

    public function test_ad_dates_use_the_configured_timezone_when_none_is_given(): void
    {
        config()->set('bikram-sambat.timezone', 'Asia/Kathmandu');

        $dateTime = (new AdDate(1996, 4, 22))->toDateTimeImmutable();

        $this->assertSame('+05:45', $dateTime->format('P'));
        $this->assertSame('1996-04-22 00:00:00', $dateTime->format('Y-m-d H:i:s'));
    }
}
