<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * Locations are managed by owners and managers of the business they belong to.
 */
class LocationPolicy
{
    public function __construct(private CurrentBusiness $currentBusiness) {}

    public function viewAny(User $user): bool
    {
        return $this->manages($user, $this->currentBusiness->get());
    }

    public function create(User $user): bool
    {
        return $this->manages($user, $this->currentBusiness->get());
    }

    public function update(User $user, Location $location): bool
    {
        return $this->manages($user, $location->business);
    }

    private function manages(User $user, Business $business): bool
    {
        return in_array($user->roleIn($business), [MemberRole::Owner, MemberRole::Manager], true);
    }
}
