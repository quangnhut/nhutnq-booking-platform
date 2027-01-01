<?php

namespace App\Models;

use App\Domain\Policies\BookingPolicy;
use App\Enums\BusinessLocale;
use App\Enums\BusinessVertical;
use App\Enums\Currency;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A tenant: one company using the platform.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property BusinessVertical $vertical
 * @property string $timezone
 * @property Currency $currency
 * @property BusinessLocale $locale
 * @property array<string, mixed> $settings
 * @property bool $is_active
 * @property int $version goes up when anything free slots depend on changes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'slug', 'vertical', 'timezone', 'currency', 'locale', 'settings', 'is_active'])]
class Business extends Model
{
    /** @use HasFactory<BusinessFactory> */
    use HasFactory, HasUlids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'settings' => '{}',
        'is_active' => true,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vertical' => BusinessVertical::class,
            'currency' => Currency::class,
            'locale' => BusinessLocale::class,
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<User, $this, Membership, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('id', 'role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Location, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    /**
     * The business's booking rules, with platform defaults for missing settings.
     */
    public function bookingPolicy(): BookingPolicy
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('booking');

        return BookingPolicy::fromSettings($this->settings, $defaults);
    }
}
