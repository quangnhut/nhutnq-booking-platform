<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;

class BusinessPolicy
{
    /**
     * Any member can open (and switch to) the business.
     */
    public function view(User $user, Business $business): bool
    {
        return $user->roleIn($business) !== null;
    }

    /**
     * Booking rules and other business settings: owners and managers.
     */
    public function manageSettings(User $user, Business $business): bool
    {
        return in_array($user->roleIn($business), [MemberRole::Owner, MemberRole::Manager], true);
    }

    /**
     * Inviting members, changing roles and removing members: owners only.
     */
    public function manageMembers(User $user, Business $business): bool
    {
        return $user->roleIn($business) === MemberRole::Owner;
    }
}
