<?php

declare(strict_types=1);

namespace Aansh\BikramSambat\Tests\Fixtures;

use Aansh\BikramSambat\AdDate;
use Aansh\BikramSambat\BsDate;
use Aansh\BikramSambat\Casts\AdDateCast;
use Aansh\BikramSambat\Casts\BsDateCast;
use Aansh\BikramSambat\Concerns\HasBikramSambatDates;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property BsDate|null $issued_on
 * @property AdDate|null $joined_on
 */
final class Employee extends Model
{
    use HasBikramSambatDates;

    /**
     * @var string
     */
    protected $table = 'employees';

    /**
     * @var list<string>
     */
    protected $guarded = [];

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => BsDateCast::class,
            'joined_on' => AdDateCast::class,
        ];
    }
}
