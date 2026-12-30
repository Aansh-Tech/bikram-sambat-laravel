<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Facades;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Illuminate\Support\Facades\Facade;

/**
 * @method static AdDate fromAd(mixed $value, string $format = 'Y-m-d', ?string $timezone = null)
 * @method static BsDate fromBs(mixed $value, string $format = 'Y-m-d')
 * @method static AdDate fromTimestamp(int $timestamp, ?string $timezone = null)
 * @method static AdDate today(?string $timezone = null)
 * @method static BsDate todayBs(?string $timezone = null)
 * @method static int daysInBsMonth(int $year, int $month)
 * @method static int daysInBsYear(int $year)
 * @method static bool isValidBs(int $year, int $month, int $day)
 * @method static bool isValidAd(int $year, int $month, int $day)
 * @method static string relativeToNepali(string $phrase)
 * @method static string nepaliDigits(int|string $value)
 *
 * @see \Aansh\BikramSambat\BikramSambat
 */
final class BikramSambat extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bikram-sambat';
    }
}
