<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\InvalidLocaleException;
use Aansh\BikramSambat\Tests\TestCase;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

final class HumanDiffAndCarbonTest extends TestCase
{
    public function test_bs_diff_for_humans_in_english_and_nepali(): void
    {
        $past = new BsDate(2082, 1, 10);
        $future = new BsDate(2082, 1, 12);

        $this->assertSame('2 days ago', $past->diffForHumans($future, 'en'));
        $this->assertSame('2 days from now', $future->diffForHumans($past, 'en'));
        $this->assertSame('२ दिन अघि', $past->diffForHumans($future, 'ne'));
        $this->assertSame('२ दिन पछि', $future->diffForHumans($past, 'ne'));
    }

    public function test_diff_for_humans_handles_singular_zero_and_cross_calendar_comparisons(): void
    {
        $day = new BsDate(2082, 1, 10);

        $this->assertSame('1 day ago', $day->diffForHumans(new BsDate(2082, 1, 11), 'en'));
        $this->assertSame('1 day from now', (new BsDate(2082, 1, 11))->diffForHumans($day, 'en'));
        $this->assertSame('१ दिन अघि', $day->diffForHumans(new BsDate(2082, 1, 11), 'ne'));
        $this->assertSame('१ दिन पछि', (new BsDate(2082, 1, 11))->diffForHumans($day, 'ne'));

        $this->assertSame('just now', $day->diffForHumans($day, 'en'));
        $this->assertSame('भर्खरै', $day->diffForHumans($day, 'ne'));

        $sameAdDay = new AdDate(2025, 4, 23); // 2082-01-10

        $this->assertSame('2 days ago', $day->diffForHumans(new AdDate(2025, 4, 25), 'en'));
        $this->assertSame('2 days from now', (new AdDate(2025, 4, 25))->diffForHumans($day, 'en'));
        $this->assertSame('just now', $day->diffForHumans($sameAdDay, 'en'));
    }

    public function test_ad_diff_for_humans_in_english_and_nepali(): void
    {
        $past = new AdDate(2025, 4, 23);
        $future = new AdDate(2025, 4, 25);

        $this->assertSame('2 days ago', $past->diffForHumans($future, 'en'));
        $this->assertSame('2 days from now', $future->diffForHumans($past, 'en'));
        $this->assertSame('२ दिन अघि', $past->diffForHumans($future, 'ne'));
        $this->assertSame('२ दिन पछि', $future->diffForHumans($past, 'ne'));
        $this->assertSame('२ दिन पछि', $future->diffForHumans(new BsDate(2082, 1, 10), 'ne'));
    }

    public function test_diff_for_humans_defaults_to_the_configured_locale(): void
    {
        config()->set('bikram-sambat.locale', 'ne');

        $this->assertSame('२ दिन अघि', (new BsDate(2082, 1, 10))->diffForHumans(new BsDate(2082, 1, 12)));
        $this->assertSame('२ दिन पछि', (new AdDate(2025, 4, 25))->diffForHumans(new AdDate(2025, 4, 23)));
    }

    public function test_diff_for_humans_compares_against_today_when_no_date_is_given(): void
    {
        Carbon::setTestNow(Carbon::create(2025, 4, 25, 12, 0, 0, 'UTC')); // 2082-01-12

        $this->assertSame('२ दिन अघि', (new BsDate(2082, 1, 10))->diffForHumans(locale: 'ne'));
        $this->assertSame('2 days from now', (new AdDate(2025, 4, 27))->diffForHumans(locale: 'en'));
        $this->assertSame('just now', (new AdDate(2025, 4, 25))->diffForHumans(locale: 'en'));
    }

    public function test_diff_for_humans_rejects_an_unsupported_locale(): void
    {
        $this->expectException(InvalidLocaleException::class);
        $this->expectExceptionMessage('Unsupported locale [fr]. Use [en] or [ne].');

        (new BsDate(2082, 1, 10))->diffForHumans(new BsDate(2082, 1, 12), 'fr');
    }

    public function test_bs_dates_convert_to_carbon_instances_at_midnight_in_the_requested_timezone(): void
    {
        $date = new BsDate(2082, 1, 15);
        $carbon = $date->toCarbon('Asia/Kathmandu');
        $immutable = $date->toCarbonImmutable('Asia/Kathmandu');

        $this->assertInstanceOf(Carbon::class, $carbon);
        $this->assertInstanceOf(CarbonImmutable::class, $immutable);
        $this->assertSame('2025-04-28 00:00:00 +05:45', $carbon->format('Y-m-d H:i:s P'));
        $this->assertSame('2025-04-28 00:00:00 +05:45', $immutable->format('Y-m-d H:i:s P'));
    }

    public function test_ad_dates_convert_to_carbon_instances_at_midnight_in_the_requested_timezone(): void
    {
        $date = new AdDate(2025, 4, 28);

        $this->assertSame('2025-04-28 00:00:00 +05:45', $date->toCarbon('Asia/Kathmandu')->format('Y-m-d H:i:s P'));
        $this->assertSame('2025-04-28 00:00:00 +05:45', $date->toCarbonImmutable('Asia/Kathmandu')->format('Y-m-d H:i:s P'));
    }

    public function test_carbon_conversion_uses_the_configured_timezone(): void
    {
        config()->set('bikram-sambat.timezone', 'Asia/Kathmandu');

        $this->assertSame('+05:45', (new BsDate(2082, 1, 15))->toCarbon()->format('P'));
        $this->assertSame('+05:45', (new AdDate(2025, 4, 28))->toCarbonImmutable()->format('P'));
    }

    public function test_dates_can_be_built_from_carbon_and_other_datetime_objects(): void
    {
        $carbon = Carbon::create(2025, 4, 28, 15, 30, 0, 'UTC');
        $immutable = CarbonImmutable::create(2025, 4, 28, 15, 30, 0, 'UTC');

        $this->assertSame('2082-01-15', (string) BsDate::fromCarbon($carbon));
        $this->assertSame('2082-01-15', (string) BsDate::fromCarbon($immutable));
        $this->assertSame('2025-04-28', (string) AdDate::fromCarbon($carbon));
        $this->assertSame('2025-04-28', (string) AdDate::fromDateTime($immutable));
    }

    public function test_from_string_factories_parse_and_validate(): void
    {
        $this->assertSame('2080-01-01', (string) BsDate::fromString('20800101', 'Ymd'));
        $this->assertSame('1996-04-22', (string) AdDate::fromString('22/04/1996', 'd/m/Y'));

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2023-02-29 is not a valid AD date.');

        AdDate::fromString('2023-02-29');
    }
}
