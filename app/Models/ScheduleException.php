<?php

namespace App\Models;

use App\Enums\ScheduleExceptionType;
use App\Models\Concerns\BelongsToBusiness;
use Database\Factories\ScheduleExceptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A date that differs from the weekly hours: a holiday of a location, or an extra opening of a resource.
 *
 * @property int $id
 * @property string $business_id
 * @property string|null $location_id set when closed
 * @property string|null $resource_id set when open
 * @property string $date local date, YYYY-MM-DD
 * @property ScheduleExceptionType $type
 * @property string|null $name of the holiday
 * @property string|null $start_time local wall clock, HH:MM:SS; null when closed, which is all day
 * @property string|null $end_time local wall clock, HH:MM:SS; 00:00:00 is the end of the day
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['date', 'type', 'name', 'start_time', 'end_time'])]
class ScheduleException extends Model
{
    /** @use HasFactory<ScheduleExceptionFactory> */
    use BelongsToBusiness, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ScheduleExceptionType::class,
        ];
    }
}
