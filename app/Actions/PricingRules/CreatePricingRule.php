<?php

namespace App\Actions\PricingRules;

use App\Actions\Audit\RecordAudit;
use App\Models\PricingRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds a pricing rule to the current business.
 */
final class CreatePricingRule
{
    public function __construct(private RecordAudit $recordAudit) {}

    /**
     * @param  array{service_id: ?string, resource_id: ?string, weekdays: list<int>, start_time: string, end_time: string, price: int, priority: int}  $data
     */
    public function handle(User $by, array $data): PricingRule
    {
        return DB::transaction(function () use ($by, $data) {
            $rule = PricingRule::create($data);

            $this->recordAudit->handle('pricing_rule.created', $by, $rule);

            return $rule;
        });
    }
}
