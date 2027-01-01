<?php

namespace App\Actions\Businesses;

use App\Actions\Audit\RecordAudit;
use App\Domain\Policies\BookingPolicy;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saves the business's booking rules into `businesses.settings`, keeping any other keys.
 */
final class UpdateBookingSettings
{
    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    public function handle(User $by, Business $business, BookingPolicy $policy): Business
    {
        return DB::transaction(function () use ($by, $business, $policy) {
            $business = Business::whereKey($business->id)->lockForUpdate()->firstOrFail();
            $before = $business->bookingPolicy()->toSettings();
            $after = $policy->toSettings();

            $changed = array_keys(array_filter($after, fn (mixed $value, string $key) => $before[$key] !== $value, ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return $business;
            }

            $business->update(['settings' => [...$business->settings, ...$after]]);

            $this->recordAudit->handle('settings.updated', $by, $business, ['changed' => $changed]);
            $this->incrementBusinessVersion->handle();

            return $business;
        });
    }
}
