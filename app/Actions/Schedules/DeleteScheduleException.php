<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\ScheduleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a holiday or an extra opening, so the weekly hours apply again.
 */
final class DeleteScheduleException
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    public function handle(User $by, ScheduleException $exception): void
    {
        DB::transaction(function () use ($by, $exception) {
            $exception->delete();

            $this->recordAudit->handle('schedule_exception.deleted', $by, $exception, ['type' => $exception->type->value]);
            $this->incrementBusinessVersion->handle();
        });
    }
}
