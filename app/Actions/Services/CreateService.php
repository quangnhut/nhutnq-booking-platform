<?php

namespace App\Actions\Services;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Enums\DepositType;
use App\Enums\ServiceKind;
use App\Models\Service;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Support\Facades\DB;

/**
 * Adds a service with its requirements to the current business, priced in the business currency.
 */
final class CreateService
{
    public function __construct(
        private CurrentBusiness $currentBusiness,
        private EnsureDepositIsValid $ensureDepositIsValid,
        private SyncRequirements $syncRequirements,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{name: string, duration_minutes: int, buffer_before: int, buffer_after: int, slot_interval_minutes: int, price: int, deposit_type: DepositType, deposit_value: int, min_notice_minutes: ?int, max_advance_days: ?int, requires_approval: bool, is_active: bool}  $data
     * @param  list<array{label: string, quantity: int, resource_ids: list<string>}>  $requirements
     */
    public function handle(User $by, array $data, array $requirements): Service
    {
        $this->ensureDepositIsValid->handle($data['deposit_type'], $data['deposit_value'], $data['price']);

        return DB::transaction(function () use ($by, $data, $requirements) {
            $service = Service::create([
                ...$data,
                'kind' => ServiceKind::Appointment,
                'currency' => $this->currentBusiness->get()->currency,
            ]);

            $this->syncRequirements->handle($service, $requirements);
            $this->recordAudit->handle('service.created', $by, $service);
            $this->incrementBusinessVersion->handle();

            return $service;
        });
    }
}
