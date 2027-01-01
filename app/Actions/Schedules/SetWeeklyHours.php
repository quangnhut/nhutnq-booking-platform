<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Domain\Schedules\TimeRange;
use App\Models\Resource;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Replaces a resource's weekly hours. Only the hours without dates: those are the ones it edits.
 */
final class SetWeeklyHours
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array<int, list<array{start: string, end: string}>>  $days  ranges (HH:MM) by ISO weekday; a missing day is a day off
     */
    public function handle(User $by, Resource $resource, array $days): void
    {
        $rows = $this->rows($days);

        DB::transaction(function () use ($by, $resource, $rows) {
            // Locked so two people saving at once cannot leave both sets of hours behind.
            $resource = Resource::whereKey($resource->id)->lockForUpdate()->firstOrFail();
            $hours = $resource->schedules()->whereNull('effective_from')->whereNull('effective_until');

            $current = (clone $hours)->orderBy('weekday')->orderBy('start_time')->get()
                ->map(fn (Schedule $schedule) => $schedule->only('weekday', 'start_time', 'end_time'))->all();

            if ($current === $rows) {
                return;
            }

            $hours->delete();
            $resource->schedules()->createMany($rows);

            $this->recordAudit->handle('schedule.updated', $by, $resource);
            $this->incrementBusinessVersion->handle();
        });
    }

    /**
     * @param  array<int, list<array{start: string, end: string}>>  $days
     * @return list<array{weekday: int, start_time: string, end_time: string}> in the order they are read back
     */
    private function rows(array $days): array
    {
        $rows = [];
        $errors = [];

        foreach ($days as $weekday => $ranges) {
            $earlier = [];

            foreach ($ranges as $index => $range) {
                $time = new TimeRange($range['start'], $range['end']);

                if (! $time->endsAfterStart()) {
                    $errors["days.{$weekday}.{$index}.end"] = __('The end must be after the start. Use 00:00 for midnight.');
                } elseif ($time->overlapsAny($earlier)) {
                    $errors["days.{$weekday}.{$index}.start"] = __('These hours overlap with other hours on the same day.');
                }

                $earlier[] = $time;
                $rows[] = ['weekday' => $weekday, 'start_time' => $range['start'].':00', 'end_time' => $range['end'].':00'];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        sort($rows);

        return $rows;
    }
}
