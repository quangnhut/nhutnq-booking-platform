<?php

namespace App\Actions\PricingRules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\PricingRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes a pricing rule.
 */
final class UpdatePricingRule
{
    public function __construct(
        private EnsureServiceUsesResource $ensureServiceUsesResource,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{service_id: ?string, resource_id: ?string, weekdays: list<int>, start_time: string, end_time: string, price: int, priority: int}  $data
     */
    public function handle(User $by, PricingRule $rule, array $data): PricingRule
    {
        $this->ensureServiceUsesResource->handle($data['service_id'], $data['resource_id']);

        return DB::transaction(function () use ($by, $rule, $data) {
            $rule->fill($data);
            $changed = array_keys($rule->getDirty());

            if ($changed !== []) {
                $rule->save();
                $this->recordAudit->handle('pricing_rule.updated', $by, $rule, ['changed' => $changed]);
                $this->incrementBusinessVersion->handle();
            }

            return $rule;
        });
    }
}
