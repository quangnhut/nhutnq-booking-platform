<?php

namespace App\Actions\Locations;

use App\Actions\Audit\RecordAudit;
use App\Models\Location;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds a location to the current business.
 */
final class CreateLocation
{
    public function __construct(private RecordAudit $recordAudit) {}

    /**
     * @param  array{name: string, address: ?string, phone: ?string, timezone: string}  $data
     */
    public function handle(User $by, array $data): Location
    {
        return DB::transaction(function () use ($by, $data) {
            $location = Location::create($data);

            $this->recordAudit->handle('location.created', $by, $location);

            return $location;
        });
    }
}
