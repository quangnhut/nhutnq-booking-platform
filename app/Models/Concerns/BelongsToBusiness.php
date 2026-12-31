<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Support\CurrentBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Scopes every query to the current business and fills `business_id` on create.
 *
 * Both throw MissingCurrentBusiness when no business is set.
 *
 * @mixin Model
 */
trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $query): void {
            $query->where($query->qualifyColumn('business_id'), app(CurrentBusiness::class)->id());
        });

        static::creating(function (Model $model): void {
            $model->setAttribute('business_id', $model->getAttribute('business_id') ?? app(CurrentBusiness::class)->id());
        });
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
