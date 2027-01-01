<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use App\Support\MemberRoles;

class BusinessPolicy
{
    public function __construct(private MemberRoles $memberRoles) {}

    /**
     * Any member can open (and switch to) the business.
     */
    public function view(User $user, Business $business): bool
    {
        return $this->memberRoles->of($user, $business) !== null;
    }

    /**
     * Booking rules and other business settings: owners and managers.
     */
    public function manageSettings(User $user, Business $business): bool
    {
        return $this->memberRoles->canManage($user, $business);
    }

    /**
     * Inviting members, changing roles and removing members: owners only.
     */
    public function manageMembers(User $user, Business $business): bool
    {
        return $this->memberRoles->of($user, $business) === MemberRole::Owner;
    }
}
