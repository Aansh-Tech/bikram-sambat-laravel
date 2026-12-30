<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\InvalidFormatException;
use Aansh\BikramSambat\Tests\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class PeriodHelpersTest extends TestCase
{
    public function test_bs_week_helpers_default_to_sunday_start_and_saturday_weekend(): void
    {
        $date = new BsDate(2082, 1, 15); // Monday

        $this->assertSame(1, $date->dayOfWeek());
        $this->assertSame('2082-01-14', (string) $date->startOfWeek());
        $this->assertSame('2082-01-20', (string) $date->endOfWeek());
        $this->assertFalse($date->isWeekend());
        $this->assertTrue((new BsDate(2082, 1, 20))->isWeekend());
        $this->assertFalse((new BsDate(2082, 1, 19))->isWeekend());
    }

    public function test_bs_week_helpers_accept_an_explicit_week_start(): void
    {
        $date = new BsDate(2082, 1, 15); // Monday

        $this->assertSame('2082-01-15', (string) $date->startOfWeek(1));
        $this->assertSame('2082-01-21', (string) $date->endOfWeek(1));
        $this->assertSame('2082-01-13', (string) $date->startOfWeek(6));
        $this->assertSame('2082-01-19', (string) $date->endOfWeek(6));
    }

    public function test_bs_week_helpers_use_configured_week_start_and_weekend_days(): void
    {
        config()->set('bikram-sambat.week_start', 1);
        config()->set('bikram-sambat.weekend_days', [5, 6]);

        $date = new BsDate(2082, 1, 15); // Monday
        $friday = new BsDate(2082, 1, 19);

        $this->assertSame('2082-01-15', (string) $date->startOfWeek());
        $this->assertSame('2082-01-21', (string) $date->endOfWeek());
        $this->assertTrue($friday->isWeekend());
        $this->assertTrue($friday->isWeekend([5, 6]));
        $this->assertFalse($friday->isWeekend([6]));
    }

    public function test_configured_week_values_are_normalized(): void
    {
        config()->set('bikram-sambat.week_start', '1');
        config()->set('bikram-sambat.weekend_days', ['6', 5, 6, 'invalid', 9]);

        $date = new BsDate(2082, 1, 15); // Monday

        $this->assertSame('2082-01-15', (string) $date->startOfWeek());
        $this->assertTrue((new BsDate(2082, 1, 19))->isWeekend());
        $this->assertTrue((new BsDate(2082, 1, 20))->isWeekend());

        config()->set('bikram-sambat.week_start', 'not-a-day');
        config()->set('bikram-sambat.weekend_days', 'not-an-array');

        $this->assertSame('2082-01-14', (string) $date->startOfWeek());
        $this->assertTrue((new BsDate(2082, 1, 20))->isWeekend());
    }

    public function test_bs_month_and_year_boundaries(): void
    {
        $date = new BsDate(2082, 5, 17);

        $this->assertSame('2082-05-01', (string) $date->startOfMonth());
        $this->assertSame('2082-05-31', (string) $date->endOfMonth());
        $this->assertSame('2082-01-01', (string) $date->startOfYear());
        $this->assertSame('2082-12-30', (string) $date->endOfYear());
        $this->assertSame('2081-12-31', (string) (new BsDate(2081, 12, 15))->endOfMonth());
    }

    public function test_ad_week_month_and_year_boundaries(): void
    {
        $date = new AdDate(2025, 4, 28); // Monday

        $this->assertSame('2025-04-27', (string) $date->startOfWeek());
        $this->assertSame('2025-05-03', (string) $date->endOfWeek());
        $this->assertSame('2025-04-28', (string) $date->startOfWeek(1));
        $this->assertSame('2025-05-04', (string) $date->endOfWeek(1));
        $this->assertFalse($date->isWeekend());
        $this->assertTrue((new AdDate(2025, 5, 3))->isWeekend());
        $this->assertSame('2025-04-01', (string) $date->startOfMonth());
        $this->assertSame('2025-04-30', (string) $date->endOfMonth());
        $this->assertSame('2025-01-01', (string) $date->startOfYear());
        $this->assertSame('2025-12-31', (string) $date->endOfYear());
    }

    public function test_ad_week_helpers_use_configured_week_start(): void
    {
        config()->set('bikram-sambat.week_start', 1);

        $date = new AdDate(2025, 4, 28);

        $this->assertSame('2025-04-28', (string) $date->startOfWeek());
        $this->assertSame('2025-05-04', (string) $date->endOfWeek());
    }

    #[DataProvider('invalidWeekProvider')]
    public function test_invalid_week_start_and_weekend_days_are_rejected(int $weekStart): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Week start must be between 0 (Sunday) and 6 (Saturday).');

        (new BsDate(2082, 1, 15))->startOfWeek($weekStart);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidWeekProvider(): iterable
    {
        yield 'negative' => [-1];

        yield 'seven' => [7];
    }

    public function test_invalid_explicit_weekend_days_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Weekend days must be integers between 0 (Sunday) and 6 (Saturday).');

        (new AdDate(2025, 4, 28))->isWeekend([6, 7]);
    }

    public function test_fiscal_year_and_quarter_for_baisakh_through_asar(): void
    {
        $date = new BsDate(2082, 1, 15);

        $this->assertSame(2081, $date->fiscalYearStartYear());
        $this->assertSame('2081/82', $date->fiscalYear());
        $this->assertSame(4, $date->fiscalQuarter());
        $this->assertSame('2081-04-01', (string) $date->startOfFiscalYear());
        $this->assertSame('2082-03-32', (string) $date->endOfFiscalYear());
        $this->assertTrue($date->isInFiscalYear('2081/82'));
        $this->assertTrue($date->isInFiscalYear('2081/2082'));
        $this->assertFalse($date->isInFiscalYear('2082/83'));
    }

    public function test_fiscal_year_and_quarter_for_shrawan_through_chaitra(): void
    {
        $date = new BsDate(2082, 4, 15);

        $this->assertSame(2082, $date->fiscalYearStartYear());
        $this->assertSame('2082/83', $date->fiscalYear());
        $this->assertSame(1, $date->fiscalQuarter());
        $this->assertSame('2082-04-01', (string) $date->startOfFiscalYear());
        $this->assertSame('2083-03-32', (string) $date->endOfFiscalYear());
        $this->assertTrue($date->isInFiscalYear('2082/83'));
        $this->assertTrue($date->isInFiscalYear('2082/2083'));
        $this->assertFalse($date->isInFiscalYear('2081/82'));
    }

    #[DataProvider('fiscalQuarterProvider')]
    public function test_fiscal_quarter_mapping(int $month, int $expectedQuarter): void
    {
        $this->assertSame($expectedQuarter, (new BsDate(2082, $month, 1))->fiscalQuarter());
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function fiscalQuarterProvider(): iterable
    {
        yield 'Shrawan starts Q1' => [4, 1];

        yield 'Ashwin ends Q1' => [6, 1];

        yield 'Kartik starts Q2' => [7, 2];

        yield 'Poush ends Q2' => [9, 2];

        yield 'Magh starts Q3' => [10, 3];

        yield 'Chaitra ends Q3' => [12, 3];

        yield 'Baisakh starts Q4' => [1, 4];

        yield 'Asar ends Q4' => [3, 4];
    }

    public function test_fiscal_year_handles_the_first_supported_year(): void
    {
        $date = new BsDate(2000, 1, 15);

        $this->assertSame('1999/00', $date->fiscalYear());
        $this->assertSame(4, $date->fiscalQuarter());
        $this->assertSame('2000-03-31', (string) $date->endOfFiscalYear());

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS year 1999 is outside the supported range 2000-2099.');

        $date->startOfFiscalYear();
    }

    public function test_fiscal_year_handles_the_last_supported_year(): void
    {
        $date = new BsDate(2099, 4, 1);

        $this->assertSame('2099/00', $date->fiscalYear());
        $this->assertSame(1, $date->fiscalQuarter());
        $this->assertSame('2099-04-01', (string) $date->startOfFiscalYear());
        $this->assertTrue($date->isInFiscalYear('2099/00'));
        $this->assertTrue($date->isInFiscalYear('2099/2100'));
        $this->assertTrue((new BsDate(2099, 12, 30))->isInFiscalYear('2099/00'));

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS year 2100 is outside the supported range 2000-2099.');

        $date->endOfFiscalYear();
    }

    public function test_malformed_fiscal_year_label_is_rejected(): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('Invalid fiscal year label [2081-82]. Use a label such as [2082/83].');

        (new BsDate(2082, 1, 15))->isInFiscalYear('2081-82');
    }

    public function test_non_consecutive_fiscal_year_label_is_rejected(): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage('Invalid fiscal year label [2081/83]. The end year must immediately follow the start year.');

        (new BsDate(2082, 1, 15))->isInFiscalYear('2081/83');
    }
}
