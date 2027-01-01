<?php

namespace App\Actions\Members;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Guards role changes and removals so a business always keeps at least one owner.
 * Must run inside a transaction: it locks the business row so two owners
 * demoting each other at the same time cannot both succeed. The lock does not
 * block inserts that only refer to the business.
 */
final class EnsureAnotherOwnerRemains
{
    public function handle(Business $business, User $member): void
    {
        Business::whereKey($business->id)->lock('for no key update')->first();

        if ($member->roleIn($business) !== MemberRole::Owner) {
            return;
        }

        $owners = $business->members()->wherePivot('role', MemberRole::Owner->value)->count();

        if ($owners <= 1) {
            throw ValidationException::withMessages([
                'member' => __('A business needs at least one owner.'),
            ]);
        }
    }
}
