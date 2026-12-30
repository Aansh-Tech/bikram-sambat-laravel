<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BikramSambat;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Exceptions\InvalidFormatException;
use Aansh\BikramSambat\Tests\TestCase;
use Carbon\Carbon;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

final class ParsingTest extends TestCase
{
    #[DataProvider('adFormatProvider')]
    public function test_it_parses_ad_strings_with_custom_formats(string $input, string $format, string $expectedBs): void
    {
        $calendar = new BikramSambat;

        $this->assertSame($expectedBs, (string) $calendar->fromAd($input, $format)->toBs());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function adFormatProvider(): iterable
    {
        yield 'iso' => ['1996-04-22', 'Y-m-d', '2053-01-10'];

        yield 'day first slashes' => ['22/04/1996', 'd/m/Y', '2053-01-10'];

        yield 'compact' => ['19960422', 'Ymd', '2053-01-10'];

        yield 'single digit month and day' => ['22.4.1996', 'j.n.Y', '2053-01-10'];

        yield 'escaped literal suffix' => ['22/04/1996 AD', 'd/m/Y \A\D', '2053-01-10'];

        yield 'escaped punctuation' => ['22-04-1996', 'd\-m\-Y', '2053-01-10'];
    }

    #[DataProvider('bsFormatProvider')]
    public function test_it_parses_bs_strings_with_custom_formats(string $input, string $format, string $expectedAd): void
    {
        $calendar = new BikramSambat;

        $this->assertSame($expectedAd, (string) $calendar->fromBs($input, $format)->toAd());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function bsFormatProvider(): iterable
    {
        yield 'iso' => ['2080-01-01', 'Y-m-d', '2023-04-14'];

        yield 'compact' => ['20800101', 'Ymd', '2023-04-14'];

        yield 'day first slashes' => ['01/01/2080', 'd/m/Y', '2023-04-14'];

        yield 'single digit fields' => ['1.1.2080', 'j.n.Y', '2023-04-14'];

        yield 'escaped literal suffix' => ['2080-01-01 BS', 'Y-m-d \B\S', '2023-04-14'];
    }

    public function test_it_accepts_datetime_and_carbon_instances_as_ad_dates(): void
    {
        $calendar = new BikramSambat;
        $dateTime = new DateTimeImmutable('1996-04-22 23:59:59', new DateTimeZone('UTC'));
        $carbon = Carbon::create(1996, 4, 22, 23, 59, 59, 'UTC');

        $this->assertSame('2053-01-10', (string) $calendar->fromAd($dateTime)->toBs());
        $this->assertSame('2053-01-10', (string) $calendar->fromAd($carbon)->toBs());
    }

    public function test_it_accepts_arrays_with_integer_or_numeric_string_fields(): void
    {
        $calendar = new BikramSambat;

        $this->assertSame('2053-01-10', (string) $calendar->fromAd(['year' => 1996, 'month' => 4, 'day' => 22])->toBs());
        $this->assertSame('2053-01-10', (string) $calendar->fromAd(['year' => '1996', 'month' => '4', 'day' => '22'])->toBs());
        $this->assertSame('2023-04-14', (string) $calendar->fromBs(['year' => 2080, 'month' => 1, 'day' => 1])->toAd());
        $this->assertSame('2081-02-32', (string) $calendar->fromBs(['year' => '2081', 'month' => '2', 'day' => '32']));
    }

    public function test_it_returns_the_same_instance_when_given_an_existing_value_object(): void
    {
        $calendar = new BikramSambat;
        $ad = new AdDate(1996, 4, 22);
        $bs = new BsDate(2053, 1, 10);

        $this->assertSame($ad, $calendar->fromAd($ad));
        $this->assertSame($bs, $calendar->fromBs($bs));
    }

    public function test_integers_are_read_as_unix_timestamps_in_the_requested_timezone(): void
    {
        $calendar = new BikramSambat;
        $boundary = Carbon::create(1996, 4, 21, 19, 0, 0, 'UTC')->getTimestamp();

        $this->assertSame('1996-04-21', (string) $calendar->fromTimestamp($boundary, 'UTC'));
        $this->assertSame('1996-04-22', (string) $calendar->fromTimestamp($boundary, 'Asia/Kathmandu'));
        $this->assertSame('1996-04-22', (string) $calendar->fromAd($boundary, 'Y-m-d', 'Asia/Kathmandu'));
        $this->assertSame('2053-01-10', (string) $calendar->fromAd($boundary, 'Y-m-d', 'Asia/Kathmandu')->toBs());
    }

    public function test_timestamps_default_to_the_configured_timezone(): void
    {
        config()->set('bikram-sambat.timezone', 'Asia/Kathmandu');

        $boundary = Carbon::create(1996, 4, 21, 19, 0, 0, 'UTC')->getTimestamp();

        $this->assertSame('1996-04-22', (string) (new BikramSambat)->fromAd($boundary));
    }

    public function test_numeric_strings_are_not_guessed_as_timestamps(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('Input [829630800] does not match format [Y-m-d].');

        (new BikramSambat)->fromAd('829630800');
    }

    public function test_format_mismatch_reports_input_and_format_in_context(): void
    {
        try {
            (new BikramSambat)->fromAd('22-04-1996');
            $this->fail('Expected a format mismatch.');
        } catch (InvalidDateException $exception) {
            $this->assertSame(
                ['input' => '22-04-1996', 'format' => 'Y-m-d'],
                $exception->context(),
            );
        }
    }

    public function test_two_digit_tokens_require_leading_zeroes_while_single_digit_tokens_do_not(): void
    {
        $calendar = new BikramSambat;

        $this->assertSame('2080-01-01', (string) $calendar->fromBs('2080-1-1', 'Y-n-j'));

        $this->expectException(InvalidDateException::class);
        $calendar->fromBs('2080-1-1');
    }

    #[DataProvider('invalidAdInputProvider')]
    public function test_it_rejects_unsupported_ad_inputs(mixed $input, string $message): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage($message);

        (new BikramSambat)->fromAd($input);
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalidAdInputProvider(): iterable
    {
        yield 'bs value object' => [new BsDate(2080, 1, 1), 'A BS date cannot be parsed as an AD date. Use fromBs() instead.'];

        yield 'null' => [null, 'Unsupported AD date input of type [null].'];

        yield 'float' => [12.5, 'Unsupported AD date input of type [float].'];

        yield 'object' => [new stdClass, 'Unsupported AD date input of type [stdClass].'];
    }

    #[DataProvider('invalidBsInputProvider')]
    public function test_it_rejects_unsupported_bs_inputs(mixed $input): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS dates must be provided as a date string or an array with year, month and day keys.');

        (new BikramSambat)->fromBs($input);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidBsInputProvider(): iterable
    {
        yield 'ad value object' => [new AdDate(1996, 4, 22)];

        yield 'datetime' => [new DateTimeImmutable('1996-04-22')];

        yield 'integer timestamp' => [829630800];

        yield 'null' => [null];

        yield 'float' => [1.5];
    }

    public function test_missing_array_key_is_reported_with_context(): void
    {
        try {
            (new BikramSambat)->fromAd(['year' => 2024, 'month' => 2]);
            $this->fail('Expected a missing-key error.');
        } catch (InvalidDateException $exception) {
            $this->assertSame('Array date input must contain year, month and day keys.', $exception->getMessage());
            $this->assertSame('day', $exception->context()['missing']);
        }
    }

    public function test_invalid_array_field_type_is_reported(): void
    {
        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('Array date field [day] must be an integer or an integer string.');

        (new BikramSambat)->fromAd(['year' => 2024, 'month' => 2, 'day' => 29.0]);
    }

    #[DataProvider('invalidFormatProvider')]
    public function test_it_rejects_invalid_input_formats(string $format, string $message): void
    {
        $this->expectException(InvalidFormatException::class);
        $this->expectExceptionMessage($message);

        (new BikramSambat)->fromAd('1996-04-22', $format);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFormatProvider(): iterable
    {
        yield 'empty format' => ['', 'Input format cannot be empty.'];

        yield 'unsupported time token' => ['Y-m-d H:i:s', 'Unsupported input format token [H].'];

        yield 'two-digit year token' => ['y-m-d', 'Unsupported input format token [y].'];

        yield 'repeated day field' => ['Y-m-d-j', 'Input format repeats the [day] field.'];

        yield 'repeated month field' => ['Y-m-n', 'Input format repeats the [month] field.'];

        yield 'missing day field' => ['Y-m', 'Input format must contain a year (Y), month (m or n) and day (d or j) token.'];

        yield 'incomplete escape' => ['Y-m-d\\', 'Input format ends with an incomplete escape sequence.'];
    }

    public function test_dates_that_match_the_format_are_still_calendar_validated(): void
    {
        $calendar = new BikramSambat;

        try {
            $calendar->fromAd('2023-02-29');
            $this->fail('Expected an invalid AD date error.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('2023-02-29 is not a valid AD date.', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2081-02-33 is not a valid BS date: month 02 of 2081 has 32 days.');

        $calendar->fromBs('2081-02-33');
    }

    public function test_try_from_string_returns_null_instead_of_throwing(): void
    {
        $calendar = new BikramSambat;

        $this->assertSame('1996-04-22', (string) AdDate::tryFromString('1996-04-22'));
        $this->assertSame('2080-01-01', (string) BsDate::tryFromString('20800101', 'Ymd'));

        $this->assertNull(AdDate::tryFromString('2023-02-29'));
        $this->assertNull(AdDate::tryFromString('not-a-date'));
        $this->assertNull(AdDate::tryFromString('1996-04-22', 'invalid H'));
        $this->assertNull(BsDate::tryFromString('2081-02-33'));
        $this->assertNull(BsDate::tryFromString('2080-1-1'));
        $this->assertNotNull($calendar->fromAd('1996-04-22'));
    }
}
