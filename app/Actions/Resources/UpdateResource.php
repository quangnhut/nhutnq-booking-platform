<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Enums\ResourceType;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes a resource. It cannot move to another location while a service uses it,
 * because a service's resources must all be at one location.
 */
final class UpdateResource
{
    public function __construct(
        private EnsureMemberCanBeLinked $ensureMemberCanBeLinked,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{location_id: string, type: ResourceType, name: string, user_id: ?int, is_active: bool}  $data
     */
    public function handle(User $by, Resource $resource, array $data): Resource
    {
        return DB::transaction(function () use ($by, $resource, $data) {
            if ($data['user_id'] !== null) {
                $this->ensureMemberCanBeLinked->handle($data['user_id'], $resource);
            }

            // Saving a service locks its resources too, so it cannot start using this one meanwhile.
            $resource = Resource::whereKey($resource->id)->lockForUpdate()->firstOrFail();
            $resource->fill($data);
            $changed = array_keys($resource->getDirty());

            if ($changed === []) {
                return $resource;
            }

            if ($resource->isDirty('location_id') && $resource->requirements()->exists()) {
                throw ValidationException::withMessages([
                    'locationId' => __('A service uses this resource. Remove it from the service before moving it.'),
                ]);
            }

            $resource->save();
            $this->recordAudit->handle('resource.updated', $by, $resource, ['changed' => $changed]);
            $this->incrementBusinessVersion->handle();

            return $resource;
        });
    }
}
