<?php

namespace App\Models;

use App\Enums\ResourceType;
use App\Models\Concerns\BelongsToBusiness;
use App\Policies\CatalogPolicy;
use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Something that can only do one thing at a time: a staff member, room, court or device.
 *
 * @property string $id
 * @property string $business_id
 * @property string $location_id
 * @property ResourceType $type
 * @property string $name
 * @property int|null $user_id the member behind a staff resource
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['location_id', 'type', 'name', 'user_id', 'is_active'])]
#[UsePolicy(CatalogPolicy::class)]
class Resource extends Model
{
    /** @use HasFactory<ResourceFactory> */
    use BelongsToBusiness, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ResourceType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<ServiceRequirement, $this>
     */
    public function requirements(): BelongsToMany
    {
        return $this->belongsToMany(ServiceRequirement::class, 'requirement_resource', 'resource_id', 'requirement_id');
    }

    /**
     * Its weekly hours.
     *
     * @return HasMany<Schedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /**
     * Its extra openings on certain dates.
     *
     * @return HasMany<ScheduleException, $this>
     */
    public function openings(): HasMany
    {
        return $this->hasMany(ScheduleException::class);
    }

    /**
     * @return HasMany<TimeOff, $this>
     */
    public function timeOff(): HasMany
    {
        return $this->hasMany(TimeOff::class);
    }
}
