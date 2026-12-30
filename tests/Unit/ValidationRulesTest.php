<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Unit;

use Aansh\BikramSambat\AdDate as AdDateValue;
use Aansh\BikramSambat\BsDate as BsDateValue;
use Aansh\BikramSambat\Rules\AdDate as AdDateRule;
use Aansh\BikramSambat\Rules\BsDate as BsDateRule;
use Aansh\BikramSambat\Tests\TestCase;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ValidationRulesTest extends TestCase
{
    /**
     * @param  list<mixed>  $rules
     */
    private function firstError(mixed $value, array $rules, string $attribute = 'issue_date'): ?string
    {
        $validator = Validator::make([$attribute => $value], [$attribute => $rules]);

        if ($validator->passes()) {
            return null;
        }

        return $validator->errors()->first($attribute);
    }

    public function test_bs_rule_passes_valid_dates_and_objects(): void
    {
        foreach (['2082-01-15', '2082-01-01', '2099-12-30', '2000-01-01'] as $value) {
            $this->assertNull($this->firstError($value, [new BsDateRule]), "Expected [{$value}] to pass.");
        }

        $this->assertNull($this->firstError(new BsDateValue(2082, 1, 15), [new BsDateRule]));
        $this->assertNull($this->firstError(null, ['nullable', new BsDateRule]));
    }

    #[DataProvider('invalidBsValueProvider')]
    public function test_bs_rule_rejects_invalid_values(mixed $value): void
    {
        $this->assertSame(
            'The issue date must be a valid Bikram Sambat date in Y-m-d format.',
            $this->firstError($value, [new BsDateRule]),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidBsValueProvider(): iterable
    {
        yield 'day beyond 31-day month' => ['2081-01-32'];

        yield 'day beyond 32-day month' => ['2081-02-33'];

        yield 'missing zero padding' => ['2082-1-15'];

        yield 'year before range' => ['1999-12-30'];

        yield 'year after range' => ['2100-01-01'];

        yield 'invalid month' => ['2082-13-01'];

        yield 'garbage' => ['not-a-date'];

        yield 'null' => [null];

        yield 'integer' => [20820115];

        yield 'ad date object' => [new AdDateValue(2025, 4, 28)];
    }

    public function test_bs_rule_enforces_inclusive_min_and_max_bounds(): void
    {
        $rule = new BsDateRule(min: '2082-01-10', max: '2082-01-20');

        $this->assertNull($this->firstError('2082-01-10', [$rule]));
        $this->assertNull($this->firstError('2082-01-15', [$rule]));
        $this->assertNull($this->firstError('2082-01-20', [$rule]));
        $this->assertSame(
            'The issue date must be on or after 2082-01-10.',
            $this->firstError('2082-01-09', [$rule]),
        );
        $this->assertSame(
            'The issue date must be on or before 2082-01-20.',
            $this->firstError('2082-01-21', [$rule]),
        );
    }

    public function test_bs_rule_enforces_exclusive_after_and_before_bounds(): void
    {
        $rule = new BsDateRule(after: '2082-01-10', before: '2082-01-20');

        $this->assertSame(
            'The issue date must be after 2082-01-10.',
            $this->firstError('2082-01-10', [$rule]),
        );
        $this->assertNull($this->firstError('2082-01-11', [$rule]));
        $this->assertNull($this->firstError('2082-01-19', [$rule]));
        $this->assertSame(
            'The issue date must be before 2082-01-20.',
            $this->firstError('2082-01-20', [$rule]),
        );
    }

    public function test_bs_rule_supports_a_custom_input_format(): void
    {
        $rule = new BsDateRule(format: 'd/m/Y');

        $this->assertNull($this->firstError('15/01/2082', [$rule]));
        $this->assertSame(
            'The issue date must be a valid Bikram Sambat date in d/m/Y format.',
            $this->firstError('2082-01-15', [$rule]),
        );
    }

    public function test_bs_rule_rejects_invalid_bounds_at_construction(): void
    {
        try {
            new BsDateRule(min: '2082-13-01');
            $this->fail('Expected an invalid min bound to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'The [min] bound [2082-13-01] is not a valid Bikram Sambat date in Y-m-d format.',
                $exception->getMessage(),
            );
        }

        try {
            new BsDateRule(max: '2082-01-32');
            $this->fail('Expected an invalid max bound to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'The [max] bound [2082-01-32] is not a valid Bikram Sambat date in Y-m-d format.',
                $exception->getMessage(),
            );
        }

        try {
            new BsDateRule(after: '2081-01-01', before: 'not-a-date');
            $this->fail('Expected an invalid before bound to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'The [before] bound [not-a-date] is not a valid Bikram Sambat date in Y-m-d format.',
                $exception->getMessage(),
            );
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The date format must not be empty.');

        new BsDateRule(format: '');
    }

    public function test_ad_rule_passes_valid_dates_and_objects(): void
    {
        foreach (['2024-02-29', '1943-04-14', '2043-04-13', '2025-04-28'] as $value) {
            $this->assertNull(
                $this->firstError($value, [new AdDateRule], 'published_on'),
                "Expected [{$value}] to pass.",
            );
        }

        $this->assertNull($this->firstError(new AdDateValue(2025, 4, 28), [new AdDateRule], 'published_on'));
        $this->assertNull($this->firstError(null, ['nullable', new AdDateRule], 'published_on'));
    }

    #[DataProvider('invalidAdValueProvider')]
    public function test_ad_rule_rejects_invalid_values(mixed $value): void
    {
        $this->assertSame(
            'The published on must be a valid Gregorian (AD) date in Y-m-d format.',
            $this->firstError($value, [new AdDateRule], 'published_on'),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidAdValueProvider(): iterable
    {
        yield 'non-leap February 29' => ['2023-02-29'];

        yield 'day before range' => ['1943-04-13'];

        yield 'day after range' => ['2043-04-14'];

        yield 'missing zero padding' => ['2025-4-28'];

        yield 'invalid month' => ['2025-13-01'];

        yield 'garbage' => ['not-a-date'];

        yield 'null' => [null];

        yield 'integer' => [20250428];

        yield 'bs date object' => [new BsDateValue(2082, 1, 15)];
    }

    public function test_ad_rule_enforces_bounds_and_exclusive_bounds(): void
    {
        $inclusive = new AdDateRule(min: '2025-04-10', max: '2025-04-20');

        $this->assertNull($this->firstError('2025-04-10', [$inclusive], 'published_on'));
        $this->assertNull($this->firstError('2025-04-20', [$inclusive], 'published_on'));
        $this->assertSame(
            'The published on must be on or after 2025-04-10.',
            $this->firstError('2025-04-09', [$inclusive], 'published_on'),
        );
        $this->assertSame(
            'The published on must be on or before 2025-04-20.',
            $this->firstError('2025-04-21', [$inclusive], 'published_on'),
        );

        $exclusive = new AdDateRule(after: '2025-04-10', before: '2025-04-20');

        $this->assertSame(
            'The published on must be after 2025-04-10.',
            $this->firstError('2025-04-10', [$exclusive], 'published_on'),
        );
        $this->assertNull($this->firstError('2025-04-11', [$exclusive], 'published_on'));
        $this->assertSame(
            'The published on must be before 2025-04-20.',
            $this->firstError('2025-04-20', [$exclusive], 'published_on'),
        );
    }

    public function test_ad_rule_supports_a_custom_input_format(): void
    {
        $rule = new AdDateRule(format: 'd/m/Y');

        $this->assertNull($this->firstError('28/04/2025', [$rule], 'published_on'));
        $this->assertSame(
            'The published on must be a valid Gregorian (AD) date in d/m/Y format.',
            $this->firstError('2025-04-28', [$rule], 'published_on'),
        );
    }

    public function test_ad_rule_rejects_invalid_bounds_at_construction(): void
    {
        try {
            new AdDateRule(max: '2023-02-29');
            $this->fail('Expected an invalid max bound to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'The [max] bound [2023-02-29] is not a valid Gregorian (AD) date in Y-m-d format.',
                $exception->getMessage(),
            );
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The date format must not be empty.');

        new AdDateRule(format: '');
    }

    public function test_rules_compose_with_built_in_laravel_rules(): void
    {
        $validator = Validator::make(
            ['issue_date' => '2082-01-15', 'published_on' => null],
            ['issue_date' => ['required', new BsDateRule], 'published_on' => ['nullable', new AdDateRule]],
        );

        $this->assertTrue($validator->passes());

        $validator = Validator::make(
            ['issue_date' => '', 'published_on' => '2023-02-29'],
            ['issue_date' => ['required', new BsDateRule], 'published_on' => ['nullable', new AdDateRule]],
        );

        $this->assertTrue($validator->fails());
        $this->assertSame('The issue date field is required.', $validator->errors()->first('issue_date'));
        $this->assertSame(
            'The published on must be a valid Gregorian (AD) date in Y-m-d format.',
            $validator->errors()->first('published_on'),
        );
    }
}
