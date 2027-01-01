<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\MemberRoles;

/**
 * Locations are managed by owners and managers of the business they belong to.
 */
class LocationPolicy
{
    public function __construct(
        private CurrentBusiness $currentBusiness,
        private MemberRoles $memberRoles,
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->memberRoles->canManage($user, $this->currentBusiness->get());
    }

    public function create(User $user): bool
    {
        return $this->memberRoles->canManage($user, $this->currentBusiness->get());
    }

    public function update(User $user, Location $location): bool
    {
        return $this->memberRoles->canManage($user, $location->business);
    }
}
