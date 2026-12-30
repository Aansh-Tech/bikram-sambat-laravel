<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\Tests\TestCase;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;

final class UtilityTest extends TestCase
{
    #[DataProvider('validBsProvider')]
    public function test_it_checks_bs_date_validity(int $year, int $month, int $day, bool $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->isValidBs($year, $month, $day));
    }

    /**
     * @return iterable<string, array{int, int, int, bool}>
     */
    public static function validBsProvider(): iterable
    {
        yield 'first supported day' => [2000, 1, 1, true];

        yield 'last supported day' => [2099, 12, 30, true];

        yield '32-day month' => [2081, 2, 32, true];

        yield 'day after 32-day month' => [2081, 2, 33, false];

        yield '31-day month overflow' => [2081, 1, 32, false];

        yield 'month zero' => [2080, 0, 1, false];

        yield 'month thirteen' => [2080, 13, 1, false];

        yield 'day zero' => [2080, 1, 0, false];

        yield 'year too early' => [1999, 12, 30, false];

        yield 'year too late' => [2100, 1, 1, false];
    }

    #[DataProvider('validAdProvider')]
    public function test_it_checks_ad_date_validity(int $year, int $month, int $day, bool $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->isValidAd($year, $month, $day));
    }

    /**
     * @return iterable<string, array{int, int, int, bool}>
     */
    public static function validAdProvider(): iterable
    {
        yield 'first supported day' => [1943, 4, 14, true];

        yield 'last supported day' => [2043, 4, 13, true];

        yield 'leap day 2024' => [2024, 2, 29, true];

        yield 'non-leap day' => [2023, 2, 29, false];

        yield 'century non-leap day' => [1900, 2, 29, false];

        yield 'day before range' => [1943, 4, 13, false];

        yield 'day after range' => [2043, 4, 14, false];

        yield 'month overflow' => [2024, 13, 1, false];

        yield 'april 31' => [2024, 4, 31, false];
    }

    public function test_today_respects_the_requested_timezone(): void
    {
        Carbon::setTestNow(Carbon::create(1996, 4, 22, 20, 0, 0, 'UTC'));

        $calendar = new BikramSambat;

        $this->assertSame('1996-04-22', (string) $calendar->today('UTC'));
        $this->assertSame('1996-04-23', (string) $calendar->today('Asia/Kathmandu'));
        $this->assertSame('2053-01-11', (string) $calendar->todayBs('Asia/Kathmandu'));
        $this->assertSame('2053-01-10', (string) $calendar->todayBs('UTC'));
    }

    public function test_today_uses_the_package_timezone_before_the_application_timezone(): void
    {
        Carbon::setTestNow(Carbon::create(1996, 4, 22, 20, 0, 0, 'UTC'));

        $calendar = new BikramSambat;

        $this->assertSame('1996-04-22', (string) $calendar->today());

        config()->set('bikram-sambat.timezone', 'Asia/Kathmandu');

        $this->assertSame('1996-04-23', (string) $calendar->today());

        config()->set('bikram-sambat.timezone', null);
        config()->set('app.timezone', 'Asia/Kathmandu');

        $this->assertSame('1996-04-23', (string) $calendar->today());
    }

    #[DataProvider('nepaliDigitsProvider')]
    public function test_it_converts_digits_to_devanagari(int|string $input, string $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->nepaliDigits($input));
    }

    /**
     * @return iterable<string, array{int|string, string}>
     */
    public static function nepaliDigitsProvider(): iterable
    {
        yield 'all digits' => ['0123456789', '०१२३४५६७८९'];

        yield 'year string' => ['2080', '२०८०'];

        yield 'integer' => [15, '१५'];

        yield 'mixed text' => ['FY 2080-81', 'FY २०८०-८१'];

        yield 'already nepali digits' => ['२०८०', '२०८०'];

        yield 'no digits' => ['Baisakh', 'Baisakh'];
    }

    #[DataProvider('relativeTimeProvider')]
    public function test_it_translates_relative_time_phrases_to_nepali(string $input, string $expected): void
    {
        $this->assertSame($expected, (new BikramSambat)->relativeToNepali($input));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function relativeTimeProvider(): iterable
    {
        yield 'one year ago' => ['1 year ago', '१ वर्ष अघि'];

        yield 'two years ago' => ['2 years ago', '२ वर्ष अघि'];

        yield 'one month ago' => ['1 month ago', '१ महिना अघि'];

        yield 'five months ago' => ['5 months ago', '५ महिना अघि'];

        yield 'one day ago' => ['1 day ago', '१ दिन अघि'];

        yield 'ten days ago' => ['10 days ago', '१० दिन अघि'];

        yield 'one week ago' => ['1 week ago', '१ हप्ता अघि'];

        yield 'three weeks ago' => ['3 weeks ago', '३ हप्ता अघि'];

        yield 'one hour ago' => ['1 hour ago', '१ घण्टा अघि'];

        yield 'twelve hours ago' => ['12 hours ago', '१२ घण्टा अघि'];

        yield 'one minute ago' => ['1 minute ago', '१ मिनेट अघि'];

        yield 'thirty minutes ago' => ['30 minutes ago', '३० मिनेट अघि'];

        yield 'one second ago' => ['1 second ago', '१ सेकेन्ड अघि'];

        yield 'forty five seconds ago' => ['45 seconds ago', '४५ सेकेन्ड अघि'];

        yield 'one year from now' => ['1 year from now', '१ वर्ष पछि'];

        yield 'two days from now' => ['2 days from now', '२ दिन पछि'];

        yield 'in three hours' => ['in 3 hours', '३ घण्टा पछि'];

        yield 'capitalized phrase' => ['In 2 Weeks', '२ हप्ता पछि'];

        yield 'just now' => ['just now', 'भर्खरै'];

        yield 'trimmed unknown phrase' => ['  sometime soon  ', 'sometime soon'];

        yield 'empty phrase' => ['', ''];
    }
}
