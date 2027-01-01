<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes time off, so the resource can be booked at that time again.
 */
final class DeleteTimeOff
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    public function handle(User $by, TimeOff $timeOff): void
    {
        DB::transaction(function () use ($by, $timeOff) {
            $timeOff->delete();

            $this->recordAudit->handle('time_off.deleted', $by, $timeOff);
            $this->incrementBusinessVersion->handle();
        });
    }
}
