<?php

namespace App\Actions\Services;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Enums\DepositType;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes a service and its requirements together: either both are saved or neither.
 */
final class UpdateService
{
    public function __construct(
        private EnsureDepositIsValid $ensureDepositIsValid,
        private SyncRequirements $syncRequirements,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{name: string, duration_minutes: int, buffer_before: int, buffer_after: int, slot_interval_minutes: int, price: int, deposit_type: DepositType, deposit_value: int, min_notice_minutes: ?int, max_advance_days: ?int, requires_approval: bool, is_active: bool}  $data
     * @param  list<array{label: string, quantity: int, resource_ids: list<string>}>  $requirements
     */
    public function handle(User $by, Service $service, array $data, array $requirements): Service
    {
        $this->ensureDepositIsValid->handle($data['deposit_type'], $data['deposit_value'], $data['price']);

        return DB::transaction(function () use ($by, $service, $data, $requirements) {
            // Locked so two people saving at once cannot leave both sets of requirements behind.
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $service->fill($data);
            $changed = array_keys($service->getDirty());
            $service->save();

            if ($this->syncRequirements->handle($service, $requirements)) {
                $changed[] = 'requirements';
            }

            if ($changed !== []) {
                $this->recordAudit->handle('service.updated', $by, $service, ['changed' => $changed]);
                $this->incrementBusinessVersion->handle();
            }

            return $service;
        });
    }
}
