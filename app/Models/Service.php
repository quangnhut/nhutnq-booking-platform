<?php

namespace App\Models;

use App\Domain\Pricing\Money;
use App\Enums\Currency;
use App\Enums\DepositType;
use App\Enums\ServiceKind;
use App\Models\Concerns\BelongsToBusiness;
use App\Policies\CatalogPolicy;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What customers book. It runs at one location: the one all its required resources are at.
 *
 * @property string $id
 * @property string $business_id
 * @property string $name
 * @property ServiceKind $kind
 * @property int $duration_minutes
 * @property int $buffer_before minutes
 * @property int $buffer_after minutes
 * @property int $slot_interval_minutes
 * @property int $price minor units
 * @property Currency $currency
 * @property DepositType $deposit_type
 * @property int $deposit_value minor units or percent, depending on the type
 * @property int|null $min_notice_minutes null: the business booking rules apply
 * @property int|null $max_advance_days null: the business booking rules apply
 * @property bool $requires_approval
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'kind', 'duration_minutes', 'buffer_before', 'buffer_after', 'slot_interval_minutes',
    'price', 'currency', 'deposit_type', 'deposit_value', 'min_notice_minutes', 'max_advance_days',
    'requires_approval', 'is_active',
])]
#[UsePolicy(CatalogPolicy::class)]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use BelongsToBusiness, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ServiceKind::class,
            'currency' => Currency::class,
            'deposit_type' => DepositType::class,
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ServiceRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(ServiceRequirement::class)->orderBy('id');
    }

    /**
     * Where the service runs: the one location its resources share.
     */
    public function location(): ?Location
    {
        return $this->requirements->first()?->resources->first()?->location;
    }

    /**
     * The base price, before pricing rules.
     */
    public function basePrice(): Money
    {
        return new Money($this->price, $this->currency);
    }
}
