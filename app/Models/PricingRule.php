<?php

namespace App\Models;

use App\Domain\Pricing\Money;
use App\Domain\Pricing\PriceRule;
use App\Enums\Currency;
use App\Models\Concerns\BelongsToBusiness;
use App\Policies\CatalogPolicy;
use Database\Factories\PricingRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A price for certain weekdays and local times, for a service, a resource, or both together.
 *
 * @property int $id
 * @property string $business_id
 * @property string|null $service_id
 * @property string|null $resource_id
 * @property list<int> $weekdays ISO weekdays, 1 (Monday) to 7 (Sunday)
 * @property string $start_time local wall clock, HH:MM:SS
 * @property string $end_time local wall clock, HH:MM:SS; 00:00:00 is the end of the day
 * @property int $price minor units
 * @property Currency $currency
 * @property int $priority the highest wins
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['service_id', 'resource_id', 'weekdays', 'start_time', 'end_time', 'price', 'currency', 'priority'])]
#[UsePolicy(CatalogPolicy::class)]
class PricingRule extends Model
{
    /** @use HasFactory<PricingRuleFactory> */
    use BelongsToBusiness, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'currency' => Currency::class,
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<Resource, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    public function money(): Money
    {
        return new Money($this->price, $this->currency);
    }

    /**
     * The rule as plain data for the PriceCalculator.
     */
    public function toPriceRule(): PriceRule
    {
        return new PriceRule(
            id: $this->id,
            serviceId: $this->service_id,
            resourceId: $this->resource_id,
            weekdays: $this->weekdays,
            startTime: $this->start_time,
            endTime: $this->end_time,
            price: $this->money(),
            priority: $this->priority,
        );
    }
}
