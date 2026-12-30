<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Concerns;

use Aansh\BikramSambat\BsDate;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Local Eloquent query scopes for columns that store BS dates as Y-m-d strings.
 *
 * ISO-formatted BS dates sort chronologically, so ordinary indexed comparison
 * and BETWEEN queries work without any conversion in the database.
 */
trait HasBikramSambatDates
{
    /**
     * Filter by an exact BS date.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsDate(Builder $query, string $column, BsDate|string $date): Builder
    {
        return $query->where($column, '=', (string) $this->resolveBsQueryDate($date));
    }

    /**
     * Filter to an inclusive BS date range.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsBetween(
        Builder $query,
        string $column,
        BsDate|string $from,
        BsDate|string $to,
    ): Builder {
        $start = $this->resolveBsQueryDate($from);
        $end = $this->resolveBsQueryDate($to);

        if ($start->diffInDays($end) > 0) {
            throw new InvalidArgumentException('The from date must be on or before the to date.');
        }

        return $query->where($column, '>=', (string) $start)->where($column, '<=', (string) $end);
    }

    /**
     * Filter to BS dates strictly before the given date.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsBefore(Builder $query, string $column, BsDate|string $date): Builder
    {
        return $query->where($column, '<', (string) $this->resolveBsQueryDate($date));
    }

    /**
     * Filter to BS dates strictly after the given date.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsAfter(Builder $query, string $column, BsDate|string $date): Builder
    {
        return $query->where($column, '>', (string) $this->resolveBsQueryDate($date));
    }

    /**
     * Filter to every date in a Bikram Sambat month.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsInMonth(Builder $query, string $column, int $year, int $month): Builder
    {
        $start = new BsDate($year, $month, 1);
        $end = $start->endOfMonth();

        return $query->where($column, '>=', (string) $start)->where($column, '<=', (string) $end);
    }

    /**
     * Filter to every date in a Bikram Sambat year.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWhereBsInYear(Builder $query, string $column, int $year): Builder
    {
        $start = new BsDate($year, 1, 1);
        $end = $start->endOfYear();

        return $query->where($column, '>=', (string) $start)->where($column, '<=', (string) $end);
    }

    private function resolveBsQueryDate(BsDate|string $date): BsDate
    {
        return $date instanceof BsDate ? $date : BsDate::fromString($date);
    }
}
