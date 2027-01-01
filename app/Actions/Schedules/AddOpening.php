<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Domain\Schedules\TimeRange;
use App\Enums\ScheduleExceptionType;
use App\Models\Resource;
use App\Models\ScheduleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Opens a resource for extra hours on one local date, besides its weekly hours.
 */
final class AddOpening
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  string  $date  YYYY-MM-DD
     * @param  string  $start  HH:MM
     * @param  string  $end  HH:MM; 00:00 is the end of the day
     */
    public function handle(User $by, Resource $resource, string $date, string $start, string $end): ScheduleException
    {
        $time = new TimeRange($start, $end);

        if (! $time->endsAfterStart()) {
            throw ValidationException::withMessages(['end' => __('The end must be after the start. Use 00:00 for midnight.')]);
        }

        return DB::transaction(function () use ($by, $resource, $date, $start, $end, $time) {
            // Locked so two people cannot both add overlapping hours.
            $resource = Resource::whereKey($resource->id)->lockForUpdate()->firstOrFail();

            $sameDay = $resource->openings()->where('date', $date)->get()
                ->map(fn (ScheduleException $opening) => new TimeRange((string) $opening->start_time, (string) $opening->end_time))
                ->all();

            if ($time->overlapsAny(array_values($sameDay))) {
                throw ValidationException::withMessages(['start' => __('These hours overlap with another extra opening on this date.')]);
            }

            $opening = $resource->openings()->create([
                'date' => $date,
                'type' => ScheduleExceptionType::Open,
                'start_time' => $start,
                'end_time' => $end,
            ]);

            $this->recordAudit->handle('opening.added', $by, $opening);
            $this->incrementBusinessVersion->handle();

            return $opening;
        });
    }
}
