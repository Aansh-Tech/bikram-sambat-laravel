<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Feature;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Exceptions\InvalidDateException;
use Aansh\BikramSambat\Tests\Fixtures\Employee;
use Aansh\BikramSambat\Tests\TestCase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use JsonException;

final class EloquentDateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('employees');
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('issued_on')->nullable();
            $table->string('joined_on')->nullable();
        });
    }

    /**
     * @throws JsonException
     */
    public function test_bs_and_ad_casts_round_trip_through_the_database(): void
    {
        $employee = Employee::query()->create([
            'name' => 'Alice',
            'issued_on' => new BsDate(2082, 1, 15),
            'joined_on' => '2025-04-28',
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->getKey(),
            'issued_on' => '2082-01-15',
            'joined_on' => '2025-04-28',
        ]);

        $fresh = Employee::query()->findOrFail($employee->getKey());

        $this->assertInstanceOf(BsDate::class, $fresh->issued_on);
        $this->assertSame('2082-01-15', (string) $fresh->issued_on);
        $this->assertSame('Baisakh', $fresh->issued_on->toArray()['month_name']);
        $this->assertInstanceOf(AdDate::class, $fresh->joined_on);
        $this->assertSame('2025-04-28', (string) $fresh->joined_on);

        $fresh->issued_on = '2082-01-16';
        $fresh->joined_on = new AdDate(2025, 4, 29);
        $fresh->save();
        $fresh->refresh();

        $this->assertSame('2082-01-16', (string) $fresh->issued_on);
        $this->assertSame('2025-04-29', (string) $fresh->joined_on);

        $array = $fresh->toArray();

        $this->assertSame('2082-01-16', $array['issued_on']);
        $this->assertSame('2025-04-29', $array['joined_on']);

        $json = json_decode(json_encode($fresh, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('2082-01-16', $json['issued_on']);
        $this->assertSame('2025-04-29', $json['joined_on']);
    }

    public function test_casts_return_null_for_null_attributes(): void
    {
        $employee = Employee::query()->create([
            'name' => 'Bob',
            'issued_on' => null,
            'joined_on' => null,
        ]);

        $fresh = Employee::query()->findOrFail($employee->getKey());

        $this->assertNull($fresh->issued_on);
        $this->assertNull($fresh->joined_on);
    }

    public function test_bs_cast_rejects_invalid_assigned_and_stored_values(): void
    {
        $employee = new Employee;

        try {
            $employee->issued_on = '2081-01-32';
            $this->fail('Expected an invalid BS date assignment to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('2081-01-32 is not a valid BS date', $exception->getMessage());
        }

        try {
            $employee->issued_on = new AdDate(2025, 4, 28);
            $this->fail('Expected an AdDate assignment to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('must be a Bikram Sambat date string', $exception->getMessage());
        }

        $employee->setRawAttributes(['issued_on' => '2082-13-01'], true);

        try {
            $value = $employee->issued_on;
            $this->fail('Expected an invalid stored BS date to fail: '.get_debug_type($value));
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS month 13 is outside the range 1-12.', $exception->getMessage());
        }

        $employee->setRawAttributes(['issued_on' => 20820115], true);

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('The [issued_on] attribute must be stored as a Bikram Sambat date string in Y-m-d format.');

        $value = $employee->issued_on;
        unset($value);
    }

    public function test_ad_cast_rejects_invalid_assigned_and_stored_values(): void
    {
        $employee = new Employee;

        try {
            $employee->joined_on = '2023-02-29';
            $this->fail('Expected an invalid AD date assignment to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('2023-02-29 is not a valid AD date.', $exception->getMessage());
        }

        try {
            $employee->joined_on = new BsDate(2082, 1, 15);
            $this->fail('Expected a BsDate assignment to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('must be a Gregorian date string', $exception->getMessage());
        }

        $employee->setRawAttributes(['joined_on' => '2023-02-29'], true);

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('2023-02-29 is not a valid AD date.');

        $value = $employee->joined_on;
        unset($value);
    }

    /**
     * @return Builder<Employee>
     */
    private function seededEmployees(): Builder
    {
        $rows = [
            ['name' => 'A', 'issued_on' => '2081-12-30'],
            ['name' => 'B', 'issued_on' => '2082-01-01'],
            ['name' => 'C', 'issued_on' => '2082-01-15'],
            ['name' => 'D', 'issued_on' => '2082-01-31'],
            ['name' => 'E', 'issued_on' => '2082-02-01'],
            ['name' => 'F', 'issued_on' => '2083-01-01'],
        ];

        foreach ($rows as $row) {
            Employee::query()->create($row);
        }

        return Employee::query()->orderBy('id');
    }

    /**
     * @param  Builder<Employee>  $query
     * @return list<string>
     */
    private function names(Builder $query): array
    {
        /** @var list<string> $names */
        $names = $query->pluck('name')->all();

        return $names;
    }

    public function test_where_bs_date_scope_matches_exact_dates(): void
    {
        $query = $this->seededEmployees();

        $this->assertSame(['C'], $this->names((clone $query)->whereBsDate('issued_on', '2082-01-15')));
        $this->assertSame(['B'], $this->names((clone $query)->whereBsDate('issued_on', new BsDate(2082, 1, 1))));
        $this->assertSame([], $this->names((clone $query)->whereBsDate('issued_on', '2082-01-16')));
    }

    public function test_where_bs_between_scope_is_inclusive_and_accepts_objects(): void
    {
        $query = $this->seededEmployees();

        $this->assertSame(['B', 'C', 'D'], $this->names(
            (clone $query)->whereBsBetween('issued_on', '2082-01-01', '2082-01-31'),
        ));

        $this->assertSame(['B', 'C', 'D'], $this->names(
            (clone $query)->whereBsBetween(
                'issued_on',
                new BsDate(2082, 1, 1),
                new BsDate(2082, 1, 31),
            ),
        ));

        $this->assertSame(['C'], $this->names(
            (clone $query)->whereBsBetween('issued_on', '2082-01-15', '2082-01-15'),
        ));
    }

    public function test_where_bs_before_and_after_scopes_are_exclusive(): void
    {
        $query = $this->seededEmployees();

        $this->assertSame(['A'], $this->names((clone $query)->whereBsBefore('issued_on', '2082-01-01')));
        $this->assertSame(['A', 'B', 'C', 'D', 'E'], $this->names((clone $query)->whereBsBefore('issued_on', '2083-01-01')));
        $this->assertSame(['E', 'F'], $this->names((clone $query)->whereBsAfter('issued_on', '2082-01-31')));
        $this->assertSame(['F'], $this->names((clone $query)->whereBsAfter('issued_on', '2082-02-01')));
    }

    public function test_where_bs_in_month_and_year_scopes(): void
    {
        $query = $this->seededEmployees();

        $this->assertSame(['B', 'C', 'D'], $this->names((clone $query)->whereBsInMonth('issued_on', 2082, 1)));
        $this->assertSame(['E'], $this->names((clone $query)->whereBsInMonth('issued_on', 2082, 2)));
        $this->assertSame(['B', 'C', 'D', 'E'], $this->names((clone $query)->whereBsInYear('issued_on', 2082)));
        $this->assertSame(['A'], $this->names((clone $query)->whereBsInYear('issued_on', 2081)));
        $this->assertSame(['F'], $this->names((clone $query)->whereBsInYear('issued_on', 2083)));
        $this->assertSame(['C', 'D', 'E'], $this->names(
            (clone $query)->whereBsInYear('issued_on', 2082)->whereBsAfter('issued_on', '2082-01-01'),
        ));
    }

    public function test_bs_query_scopes_validate_their_arguments(): void
    {
        $query = $this->seededEmployees();

        try {
            (clone $query)->whereBsBetween('issued_on', '2082-02-01', '2082-01-01')->get();
            $this->fail('Expected a reversed BS range to fail.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('The from date must be on or before the to date.', $exception->getMessage());
        }

        try {
            (clone $query)->whereBsDate('issued_on', '2082-13-01')->get();
            $this->fail('Expected an invalid BS query date to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS month 13 is outside the range 1-12.', $exception->getMessage());
        }

        try {
            (clone $query)->whereBsInMonth('issued_on', 2082, 13)->get();
            $this->fail('Expected an invalid BS month to fail.');
        } catch (InvalidDateException $exception) {
            $this->assertStringContainsString('BS month 13 is outside the range 1-12.', $exception->getMessage());
        }

        $this->expectException(InvalidDateException::class);
        $this->expectExceptionMessage('BS year 2100 is outside the supported range 2000-2099.');

        (clone $query)->whereBsInYear('issued_on', 2100)->get();
    }
}
