<?php

namespace App\Actions\Locations;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes a location's details. The audit log records which fields changed, not their values.
 */
final class UpdateLocation
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{name: string, address: ?string, phone: ?string, timezone: string}  $data
     */
    public function handle(User $by, Location $location, array $data): Location
    {
        return DB::transaction(function () use ($by, $location, $data) {
            $location->fill($data);
            $changed = array_keys($location->getDirty());

            if ($changed !== []) {
                $location->save();
                $this->recordAudit->handle('location.updated', $by, $location, ['changed' => $changed]);
                $this->incrementBusinessVersion->handle();
            }

            return $location;
        });
    }
}
