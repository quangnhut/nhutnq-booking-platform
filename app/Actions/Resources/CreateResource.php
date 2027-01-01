<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Enums\ResourceType;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds a resource to the current business.
 */
final class CreateResource
{
    public function __construct(
        private EnsureMemberCanBeLinked $ensureMemberCanBeLinked,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{location_id: string, type: ResourceType, name: string, user_id: ?int, is_active: bool}  $data
     */
    public function handle(User $by, array $data): Resource
    {
        return DB::transaction(function () use ($by, $data) {
            if ($data['user_id'] !== null) {
                $this->ensureMemberCanBeLinked->handle($data['user_id']);
            }

            $resource = Resource::create($data);

            $this->recordAudit->handle('resource.created', $by, $resource, ['type' => $resource->type->value]);
            $this->incrementBusinessVersion->handle();

            return $resource;
        });
    }
}
