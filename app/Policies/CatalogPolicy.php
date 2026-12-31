<?php

namespace App\Policies;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use App\Support\CurrentBusiness;

/**
 * The catalog is managed by owners and managers of the business it belongs to.
 */
class CatalogPolicy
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

    public function update(User $user, Resource|Service $item): bool
    {
        return $this->manages($user, $item->business);
    }

    private function manages(User $user, Business $business): bool
    {
        return in_array($user->roleIn($business), [MemberRole::Owner, MemberRole::Manager], true);
    }
}
