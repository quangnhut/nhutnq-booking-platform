<?php

namespace App\Actions\PricingRules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\PricingRule;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Support\Facades\DB;

/**
 * Adds a pricing rule to the current business, in the business currency.
 */
final class CreatePricingRule
{
    public function __construct(
        private CurrentBusiness $currentBusiness,
        private EnsureServiceUsesResource $ensureServiceUsesResource,
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  array{service_id: ?string, resource_id: ?string, weekdays: list<int>, start_time: string, end_time: string, price: int, priority: int}  $data
     */
    public function handle(User $by, array $data): PricingRule
    {
        $this->ensureServiceUsesResource->handle($data['service_id'], $data['resource_id']);

        return DB::transaction(function () use ($by, $data) {
            $rule = PricingRule::create([...$data, 'currency' => $this->currentBusiness->get()->currency]);

            $this->recordAudit->handle('pricing_rule.created', $by, $rule);
            $this->incrementBusinessVersion->handle();

            return $rule;
        });
    }
}
