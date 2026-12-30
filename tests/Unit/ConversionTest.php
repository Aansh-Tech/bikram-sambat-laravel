<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConversionTest extends TestCase
{
    #[DataProvider('adToBsProvider')]
    public function test_it_converts_ad_dates_to_bs(string $ad, string $bs): void
    {
        $calendar = new BikramSambat;

        $this->assertSame($bs, (string) $calendar->fromAd($ad)->toBs());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adToBsProvider(): iterable
    {
        yield 'reference historical date' => ['1996-04-22', '2053-01-10'];

        yield '1972' => ['1972-07-19', '2029-04-04'];

        yield '1966' => ['1966-04-02', '2022-12-20'];

        yield 'new year 2080' => ['2023-04-14', '2080-01-01'];

        yield '2081 first day' => ['2024-05-12', '2081-01-30'];

        yield '32-day Jestha' => ['2024-06-14', '2081-02-32'];

        yield 'earliest supported AD date' => ['1943-04-14', '2000-01-01'];

        yield 'latest supported AD date' => ['2043-04-13', '2099-12-30'];

        yield 'end of 1999' => ['1999-12-31', '2056-09-16'];

        yield 'start of 2000' => ['2000-01-01', '2056-09-17'];

        yield '2062 Baisakh 31' => ['2005-05-14', '2062-01-31'];

        yield '2062 Jestha 1' => ['2005-05-15', '2062-02-01'];

        yield 'leap day 2000' => ['2000-02-29', '2056-11-17'];

        yield 'leap day 2004' => ['2004-02-29', '2060-11-17'];

        yield 'last day of 2033' => ['2033-12-31', '2090-09-16'];

        yield '2081 Asar 1' => ['2024-06-15', '2081-03-01'];

        yield '2081 new year' => ['2024-04-13', '2081-01-01'];

        yield 'leap day 2024' => ['2024-02-29', '2080-11-17'];
    }

    #[DataProvider('bsToAdProvider')]
    public function test_it_converts_bs_dates_to_ad(string $bs, string $ad): void
    {
        $calendar = new BikramSambat;

        $this->assertSame($ad, (string) $calendar->fromBs($bs)->toAd());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function bsToAdProvider(): iterable
    {
        yield 'reference historical date' => ['2053-01-10', '1996-04-22'];

        yield '1972' => ['2029-04-04', '1972-07-19'];

        yield '1966' => ['2022-12-20', '1966-04-02'];

        yield 'new year 2080' => ['2080-01-01', '2023-04-14'];

        yield '2081 first day' => ['2081-01-30', '2024-05-12'];

        yield '32-day Jestha' => ['2081-02-32', '2024-06-14'];

        yield 'earliest supported BS date' => ['2000-01-01', '1943-04-14'];

        yield 'latest supported BS date' => ['2099-12-30', '2043-04-13'];

        yield 'end of 2056' => ['2056-09-16', '1999-12-31'];

        yield 'start of 2057' => ['2057-01-01', '2000-04-13'];

        yield '2062 Baisakh 31' => ['2062-01-31', '2005-05-14'];

        yield '2062 Jestha 1' => ['2062-02-01', '2005-05-15'];

        yield '2080 Asar 1' => ['2080-06-01', '2023-09-18'];

        yield '2080 Chaitra 1' => ['2080-12-01', '2024-03-14'];

        yield '2080 last day' => ['2080-12-30', '2024-04-12'];

        yield '2081 new year' => ['2081-01-01', '2024-04-13'];

        yield '2090 Ashoj 16' => ['2090-09-16', '2033-12-31'];
    }

    public function test_every_supported_day_round_trips_and_the_calendar_is_continuous(): void
    {
        $count = 0;
        $previous = null;
        $last = null;

        for ($year = 2000; $year <= 2099; $year++) {
            for ($month = 1; $month <= 12; $month++) {
                $days = (new BikramSambat)->daysInBsMonth($year, $month);
                $this->assertGreaterThanOrEqual(29, $days);
                $this->assertLessThanOrEqual(32, $days);

                for ($day = 1; $day <= $days; $day++) {
                    $bs = new BsDate($year, $month, $day);
                    $ad = $bs->toAd();

                    $this->assertSame((string) $bs, (string) $ad->toBs());

                    if ($previous instanceof AdDate) {
                        $this->assertSame(1, $ad->diffInDays($previous));
                    }

                    $previous = $ad;
                    $last = $ad;
                    $count++;
                }
            }
        }

        $this->assertSame(36525, $count);
        $this->assertSame('2043-04-13', (string) $last);
    }

    #[DataProvider('daysInMonthProvider')]
    public function test_it_reports_days_in_bs_month(int $year, int $month, int $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->daysInBsMonth($year, $month));
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function daysInMonthProvider(): iterable
    {
        yield '2000 Baisakh' => [2000, 1, 30];

        yield '2003 Jestha' => [2003, 2, 32];

        yield '2005 Asar' => [2005, 3, 32];

        yield '2010 Shrawan' => [2010, 4, 32];

        yield '2022 Ashwin' => [2022, 6, 30];

        yield '2026 Kartik' => [2026, 7, 30];

        yield '2062 Baisakh' => [2062, 1, 31];

        yield '2062 Jestha' => [2062, 2, 31];

        yield '2062 Asar' => [2062, 3, 31];

        yield '2080 Baisakh' => [2080, 1, 31];

        yield '2080 Jestha' => [2080, 2, 32];

        yield '2080 Poush' => [2080, 9, 29];

        yield '2081 Jestha' => [2081, 2, 32];

        yield '2081 Chaitra' => [2081, 12, 31];

        yield '2099 Chaitra' => [2099, 12, 30];
    }

    #[DataProvider('daysInYearProvider')]
    public function test_it_reports_days_in_bs_year(int $year, int $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->daysInBsYear($year));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function daysInYearProvider(): iterable
    {
        yield '2000' => [2000, 365];

        yield '2003' => [2003, 366];

        yield '2053' => [2053, 365];

        yield '2062' => [2062, 365];

        yield '2080' => [2080, 365];

        yield '2081' => [2081, 366];

        yield '2087' => [2087, 366];

        yield '2096' => [2096, 364];

        yield '2099' => [2099, 365];
    }

    public function test_it_rejects_bs_dates_outside_the_supported_years(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS year 1999 is outside the supported range 2000-2099.');

        new BsDate(1999, 1, 1);
    }

    public function test_it_rejects_bs_dates_after_the_table(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS year 2100 is outside the supported range 2000-2099.');

        new BsDate(2100, 1, 1);
    }

    public function test_it_rejects_invalid_bs_months(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS month 13 is outside the range 1-12.');

        new BsDate(2080, 13, 1);
    }

    public function test_it_rejects_bs_days_beyond_the_month_length(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2081-01-32 is not a valid BS date: month 01 of 2081 has 31 days.');

        new BsDate(2081, 1, 32);
    }

    public function test_it_rejects_invalid_ad_dates(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2023-02-29 is not a valid AD date.');

        new AdDate(2023, 2, 29);
    }

    public function test_it_accepts_leap_days_in_ad(): void
    {
        $this->assertSame('2024-02-29', (string) new AdDate(2024, 2, 29));
        $this->assertSame('2000-02-29', (string) new AdDate(2000, 2, 29));
    }

    public function test_it_rejects_ad_dates_before_the_supported_range(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('1943-04-13 AD is outside the supported range 1943-04-14 to 2043-04-13.');

        new AdDate(1943, 4, 13);
    }

    public function test_it_rejects_ad_dates_after_the_supported_range(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2043-04-14 AD is outside the supported range 1943-04-14 to 2043-04-13.');

        new AdDate(2043, 4, 14);
    }

    public function test_days_in_month_rejects_out_of_range_years_and_months(): void
    {
        $calendar = new BikramSambat;

        try {
            $calendar->daysInBsMonth(1999, 1);
            $this->fail('Expected an out-of-range year to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS year 1999 is outside', $exception->getMessage());
        }

        try {
            $calendar->daysInBsMonth(2080, 0);
            $this->fail('Expected month zero to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS month 0 is outside the range 1-12.', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $calendar->daysInBsYear(2100);
    }
}
