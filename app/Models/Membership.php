<?php

namespace App\Models;

use App\Enums\MemberRole;
use App\Support\MemberRoles;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A user's membership of a business (the `business_user` pivot).
 *
 * @property int $id
 * @property string $business_id
 * @property int $user_id
 * @property MemberRole $role
 */
class Membership extends Pivot
{
    protected $table = 'business_user';

    public $incrementing = true;

    protected static function booted(): void
    {
        static::saved(fn () => app(MemberRoles::class)->forget());
        static::deleted(fn () => app(MemberRoles::class)->forget());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
        ];
    }
}
