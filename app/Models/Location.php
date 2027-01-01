<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A branch of a business, with its own IANA timezone.
 *
 * @property string $id
 * @property string $business_id
 * @property string $name
 * @property string|null $address
 * @property string|null $phone
 * @property string $timezone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'address', 'phone', 'timezone'])]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use BelongsToBusiness, HasFactory, HasUlids;

    /**
     * The dates it is closed.
     *
     * @return HasMany<ScheduleException, $this>
     */
    public function holidays(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }
}
