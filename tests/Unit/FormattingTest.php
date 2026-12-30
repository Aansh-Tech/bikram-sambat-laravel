<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidLocaleException;
use Aansh\BikramSambat\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class FormattingTest extends TestCase
{
    #[DataProvider('bsFormatProvider')]
    public function test_it_formats_bs_dates(int $year, int $month, int $day, string $format, string $locale, string $expected): void
    {
        $this->assertSame($expected, (new BsDate($year, $month, $day))->format($format, $locale));
    }

    /**
     * @return iterable<string, array{int, int, int, string, string, string}>
     */
    public static function bsFormatProvider(): iterable
    {
        yield 'english long' => [2053, 1, 10, 'l, j F Y', 'en', 'Monday, 10 Baisakh 2053'];

        yield 'english day first' => [2053, 1, 10, 'd F Y, l', 'en', '10 Baisakh 2053, Monday'];

        yield 'nepali long' => [2053, 1, 10, 'l, j F Y', 'ne', 'सोमबार, १० बैशाख २०५३'];

        yield 'nepali day first' => [2053, 1, 10, 'd F Y, l', 'ne', '१० बैशाख २०५३, सोमबार'];

        yield 'english short tokens and ordinal' => [2053, 1, 10, 'D, jS M y', 'en', 'Mon, 10th Bai 53'];

        yield 'nepali short tokens omit ordinal' => [2053, 1, 10, 'D, jS M y', 'ne', 'सोम, १० बैशाख ५३'];

        yield 'nepali numeric separators' => [2053, 1, 10, 'Y/m/d', 'ne', '२०५३/०१/१०'];

        yield 'all numeric tokens in english' => [2081, 2, 32, 'Y|y|m|n|d|j|N|w|z|t|S', 'en', '2081|81|02|2|32|32|5|5|62|32|nd'];

        yield 'all numeric tokens in nepali' => [2081, 2, 32, 'Y|y|m|n|d|j|N|w|z|t|S', 'ne', '२०८१|८१|०२|२|३२|३२|५|५|६२|३२|'];

        yield 'saturday short weekday' => [2053, 1, 15, 'l D w N', 'en', 'Saturday Sat 6 6'];
    }

    #[DataProvider('adFormatProvider')]
    public function test_it_formats_ad_dates(int $year, int $month, int $day, string $format, string $locale, string $expected): void
    {
        $this->assertSame($expected, (new AdDate($year, $month, $day))->format($format, $locale));
    }

    /**
     * @return iterable<string, array{int, int, int, string, string, string}>
     */
    public static function adFormatProvider(): iterable
    {
        yield 'english long' => [1996, 4, 22, 'l, jS F Y', 'en', 'Monday, 22nd April 1996'];

        yield 'english day first' => [1996, 4, 22, 'd F Y, l', 'en', '22 April 1996, Monday'];

        yield 'nepali long' => [1996, 4, 22, 'l, j F Y', 'ne', 'सोमबार, २२ अप्रिल १९९६'];

        yield 'nepali day first' => [1996, 4, 22, 'd F Y, l', 'ne', '२२ अप्रिल १९९६, सोमबार'];

        yield 'english short tokens and ordinal' => [1996, 4, 22, 'D, jS M y', 'en', 'Mon, 22nd Apr 96'];

        yield 'nepali short tokens omit ordinal' => [1996, 4, 22, 'D, jS M y', 'ne', 'सोम, २२ अप्रिल ९६'];

        yield 'all numeric tokens in english' => [2024, 6, 14, 'Y|y|m|n|d|j|N|w|z|t|S', 'en', '2024|24|06|6|14|14|5|5|165|30|th'];

        yield 'all numeric tokens in nepali' => [2024, 6, 14, 'Y|y|m|n|d|j|N|w|z|t|S', 'ne', '२०२४|२४|०६|६|१४|१४|५|५|१६५|३०|'];

        yield 'sunday edge values' => [2024, 1, 7, 'l D N w', 'en', 'Sunday Sun 7 0'];

        yield 'sunday edge values in nepali' => [2024, 1, 7, 'l D N w', 'ne', 'आइतबार आइत ७ ०'];
    }

    #[DataProvider('ordinalProvider')]
    public function test_ordinal_suffixes(int $day, string $suffix): void
    {
        $this->assertSame('January '.$day.$suffix, (new AdDate(2024, 1, $day))->format('F jS', 'en'));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function ordinalProvider(): iterable
    {
        yield [1, 'st'];

        yield [2, 'nd'];

        yield [3, 'rd'];

        yield [4, 'th'];

        yield [11, 'th'];

        yield [12, 'th'];

        yield [13, 'th'];

        yield [21, 'st'];

        yield [22, 'nd'];

        yield [23, 'rd'];

        yield [31, 'st'];
    }

    public function test_unknown_letters_are_left_alone(): void
    {
        $this->assertSame('Q 2053-01-10 at H:i', (new BsDate(2053, 1, 10))->format('Q Y-m-d \a\t H:i', 'en'));
    }

    public function test_backslash_escapes_tokens_and_itself(): void
    {
        $date = new BsDate(2053, 1, 10);

        $this->assertSame('Y', $date->format('\Y', 'en'));
        $this->assertSame('l Monday', $date->format('\l l', 'en'));
        $this->assertSame('\\', $date->format('\\\\', 'en'));
        $this->assertSame('2053\\', $date->format('Y\\', 'en'));
        $this->assertSame('2053 & 01', $date->format('Y \& m', 'en'));
    }

    public function test_null_format_and_locale_use_configuration_defaults(): void
    {
        config()->set('bikram-sambat.format', 'd/m/Y');
        config()->set('bikram-sambat.locale', 'ne');

        $this->assertSame('१०/०१/२०५३', (new BsDate(2053, 1, 10))->format());
        $this->assertSame('२२/०४/१९९६', (new AdDate(1996, 4, 22))->format());

        config()->set('bikram-sambat.format', 'Y-m-d');
        config()->set('bikram-sambat.locale', 'en');

        $this->assertSame('2053-01-10', (new BsDate(2053, 1, 10))->format());
        $this->assertSame('1996-04-22', (new AdDate(1996, 4, 22))->format());
    }

    public function test_explicit_empty_format_produces_an_empty_string(): void
    {
        $this->assertSame('', (new BsDate(2053, 1, 10))->format('', 'en'));
    }

    public function test_locale_is_case_insensitive_and_trimmed(): void
    {
        $this->assertSame('Monday, 10 Baisakh 2053', (new BsDate(2053, 1, 10))->format('l, j F Y', ' EN '));
    }

    public function test_unsupported_locale_is_rejected(): void
    {
        $this->expectException(InvalidLocaleException::class);
        $this->expectExceptionMessage('Unsupported locale [fr]. Use [en] or [ne].');

        (new BsDate(2053, 1, 10))->format('Y-m-d', 'fr');
    }

    public function test_every_bs_month_name_is_available_in_both_locales(): void
    {
        $english = ['Baisakh', 'Jestha', 'Asar', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];
        $nepali = ['बैशाख', 'जेठ', 'असार', 'साउन', 'भदौ', 'असोज', 'कार्तिक', 'मंसिर', 'पुष', 'माघ', 'फागुन', 'चैत'];

        foreach (range(1, 12) as $month) {
            $this->assertSame($english[$month - 1], (new BsDate(2080, $month, 1))->format('F', 'en'));
            $this->assertSame($nepali[$month - 1], (new BsDate(2080, $month, 1))->format('F', 'ne'));
        }
    }

    public function test_every_ad_month_name_is_available_in_both_locales(): void
    {
        $english = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $nepali = ['जनवरी', 'फेब्रुअरी', 'मार्च', 'अप्रिल', 'मे', 'जुन', 'जुलाई', 'अगस्ट', 'सेप्टेम्बर', 'अक्टोबर', 'नोभेम्बर', 'डिसेम्बर'];

        foreach (range(1, 12) as $month) {
            $this->assertSame($english[$month - 1], (new AdDate(2024, $month, 1))->format('F', 'en'));
            $this->assertSame($nepali[$month - 1], (new AdDate(2024, $month, 1))->format('F', 'ne'));
        }
    }
}
