<?php

namespace App\Models;

use App\Enums\MemberRole;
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
