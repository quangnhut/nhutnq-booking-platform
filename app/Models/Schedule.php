<?php

namespace App\Models;

use App\Domain\Schedules\TimeRange;
use App\Domain\Schedules\WeeklyRange;
use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One range of a resource's weekly hours, in the location's local time.
 * Reached only through its resource, which is scoped to the business.
 *
 * @property int $id
 * @property string $resource_id
 * @property int $weekday ISO weekday, 1 (Monday) to 7 (Sunday)
 * @property string $start_time local wall clock, HH:MM:SS
 * @property string $end_time local wall clock, HH:MM:SS; 00:00:00 is the end of the day
 * @property string|null $effective_from first local date, YYYY-MM-DD
 * @property string|null $effective_until last local date, YYYY-MM-DD
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['weekday', 'start_time', 'end_time', 'effective_from', 'effective_until'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    /**
     * The range as plain data for schedule calculations.
     */
    public function toWeeklyRange(): WeeklyRange
    {
        return new WeeklyRange(
            weekday: $this->weekday,
            time: new TimeRange($this->start_time, $this->end_time),
            effectiveFrom: $this->effective_from,
            effectiveUntil: $this->effective_until,
        );
    }
}
