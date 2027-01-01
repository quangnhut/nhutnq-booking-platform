<?php

namespace App\Actions\PricingRules;

use App\Models\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * A rule for a service on a resource that the service does not use would never apply.
 */
final class EnsureServiceUsesResource
{
    public function handle(?string $serviceId, ?string $resourceId): void
    {
        if ($serviceId === null || $resourceId === null) {
            return;
        }

        $used = Resource::whereKey($resourceId)
            ->whereHas('requirements', fn (Builder $query) => $query->where('service_id', $serviceId))
            ->exists();

        if (! $used) {
            throw ValidationException::withMessages(['resourceId' => __('This service does not use this resource.')]);
        }
    }
}
