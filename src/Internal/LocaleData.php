<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Internal;

use Aansh\BikramSambat\Exceptions\InvalidLocaleException;

/**
 * @internal
 */
final class LocaleData
{
    /**
     * @var list<string>
     */
    public const SUPPORTED_LOCALES = ['en', 'ne'];

    /**
     * @var array<int, string>
     */
    private const BS_MONTHS_EN = [
        1 => 'Baisakh',
        2 => 'Jestha',
        3 => 'Asar',
        4 => 'Shrawan',
        5 => 'Bhadra',
        6 => 'Ashwin',
        7 => 'Kartik',
        8 => 'Mangsir',
        9 => 'Poush',
        10 => 'Magh',
        11 => 'Falgun',
        12 => 'Chaitra',
    ];

    /**
     * @var array<int, string>
     */
    private const BS_MONTHS_EN_SHORT = [
        1 => 'Bai',
        2 => 'Jes',
        3 => 'Asa',
        4 => 'Shr',
        5 => 'Bha',
        6 => 'Ash',
        7 => 'Kar',
        8 => 'Man',
        9 => 'Pou',
        10 => 'Mag',
        11 => 'Fal',
        12 => 'Cha',
    ];

    /**
     * @var array<int, string>
     */
    private const BS_MONTHS_NE = [
        1 => 'बैशाख',
        2 => 'जेठ',
        3 => 'असार',
        4 => 'साउन',
        5 => 'भदौ',
        6 => 'असोज',
        7 => 'कार्तिक',
        8 => 'मंसिर',
        9 => 'पुष',
        10 => 'माघ',
        11 => 'फागुन',
        12 => 'चैत',
    ];

    /**
     * @var array<int, string>
     */
    private const AD_MONTHS_EN = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    /**
     * @var array<int, string>
     */
    private const AD_MONTHS_EN_SHORT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Aug',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dec',
    ];

    /**
     * @var array<int, string>
     */
    private const AD_MONTHS_NE = [
        1 => 'जनवरी',
        2 => 'फेब्रुअरी',
        3 => 'मार्च',
        4 => 'अप्रिल',
        5 => 'मे',
        6 => 'जुन',
        7 => 'जुलाई',
        8 => 'अगस्ट',
        9 => 'सेप्टेम्बर',
        10 => 'अक्टोबर',
        11 => 'नोभेम्बर',
        12 => 'डिसेम्बर',
    ];

    /**
     * @var array<int, string>
     */
    private const AD_MONTHS_NE_SHORT = [
        1 => 'जन',
        2 => 'फेब',
        3 => 'मार्च',
        4 => 'अप्रिल',
        5 => 'मे',
        6 => 'जुन',
        7 => 'जुल',
        8 => 'अग',
        9 => 'सेप',
        10 => 'अक्ट',
        11 => 'नोभ',
        12 => 'डिस',
    ];

    /**
     * Indexed by 0 (Sunday) through 6 (Saturday).
     *
     * @var array<int, string>
     */
    private const WEEKDAYS_EN = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    /**
     * @var array<int, string>
     */
    private const WEEKDAYS_EN_SHORT = [
        0 => 'Sun',
        1 => 'Mon',
        2 => 'Tue',
        3 => 'Wed',
        4 => 'Thu',
        5 => 'Fri',
        6 => 'Sat',
    ];

    /**
     * @var array<int, string>
     */
    private const WEEKDAYS_NE = [
        0 => 'आइतबार',
        1 => 'सोमबार',
        2 => 'मंगलबार',
        3 => 'बुधबार',
        4 => 'बिहिबार',
        5 => 'शुक्रबार',
        6 => 'शनिबार',
    ];

    /**
     * @var array<int, string>
     */
    private const WEEKDAYS_NE_SHORT = [
        0 => 'आइत',
        1 => 'सोम',
        2 => 'मंगल',
        3 => 'बुध',
        4 => 'बिहि',
        5 => 'शुक्र',
        6 => 'शनि',
    ];

    public static function normalizeLocale(?string $locale): string
    {
        $resolved = strtolower(trim($locale ?? Defaults::locale()));

        if (! in_array($resolved, self::SUPPORTED_LOCALES, true)) {
            throw new InvalidLocaleException(
                "Unsupported locale [{$resolved}]. Use [en] or [ne].",
                ['locale' => $resolved],
            );
        }

        return $resolved;
    }

    public static function bsMonth(int $month, string $locale): string
    {
        return $locale === 'ne' ? self::BS_MONTHS_NE[$month] : self::BS_MONTHS_EN[$month];
    }

    public static function bsMonthShort(int $month, string $locale): string
    {
        return $locale === 'ne' ? self::BS_MONTHS_NE[$month] : self::BS_MONTHS_EN_SHORT[$month];
    }

    public static function adMonth(int $month, string $locale): string
    {
        return $locale === 'ne' ? self::AD_MONTHS_NE[$month] : self::AD_MONTHS_EN[$month];
    }

    public static function adMonthShort(int $month, string $locale): string
    {
        return $locale === 'ne' ? self::AD_MONTHS_NE_SHORT[$month] : self::AD_MONTHS_EN_SHORT[$month];
    }

    public static function weekday(int $dayOfWeek, string $locale): string
    {
        return $locale === 'ne' ? self::WEEKDAYS_NE[$dayOfWeek] : self::WEEKDAYS_EN[$dayOfWeek];
    }

    public static function weekdayShort(int $dayOfWeek, string $locale): string
    {
        return $locale === 'ne' ? self::WEEKDAYS_NE_SHORT[$dayOfWeek] : self::WEEKDAYS_EN_SHORT[$dayOfWeek];
    }
}
