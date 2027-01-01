<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Domain\Schedules\LocalTime;
use App\Models\Resource;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Blocks a resource between two local times of its location. When clocks go back, a time
 * that happens twice is covered both times. The reason is never written to the audit log.
 */
final class AddTimeOff
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{start_date: string, start_time: string, end_date: string, end_time: string, reason: ?string}  $data  dates YYYY-MM-DD, times HH:MM
     */
    public function handle(User $by, Resource $resource, array $data): TimeOff
    {
        $timezone = $resource->location->timezone;
        $start = LocalTime::earliest($data['start_date'], $data['start_time'], $timezone);
        $end = LocalTime::latest($data['end_date'], $data['end_time'], $timezone);

        if ($start === null || $end === null) {
            throw ValidationException::withMessages([
                $start === null ? 'startTime' : 'endTime' => __('This time does not exist on this date, because the clocks go forward.'),
            ]);
        }

        if ($end <= $start) {
            throw ValidationException::withMessages(['endTime' => __('The end must be after the start.')]);
        }

        if ($end->isPast()) {
            throw ValidationException::withMessages(['endTime' => __('The end must be in the future.')]);
        }

        return DB::transaction(function () use ($by, $resource, $start, $end, $data) {
            $timeOff = $resource->timeOff()->create([
                'starts_at' => $start,
                'ends_at' => $end,
                'reason' => $data['reason'],
            ]);

            $this->recordAudit->handle('time_off.added', $by, $timeOff);
            $this->incrementBusinessVersion->handle();

            return $timeOff;
        });
    }
}
