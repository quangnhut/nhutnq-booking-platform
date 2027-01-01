<?php

namespace App\Actions\PricingRules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Models\PricingRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a pricing rule. Bookings keep the price they were made with.
 */
final class DeletePricingRule
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    public function handle(User $by, PricingRule $rule): void
    {
        DB::transaction(function () use ($by, $rule) {
            $rule->delete();

            $this->recordAudit->handle('pricing_rule.deleted', $by, $rule);
            $this->incrementBusinessVersion->handle();
        });
    }
}
