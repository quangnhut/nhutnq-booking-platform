<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\PricingRule;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use App\Support\CurrentBusiness;
use App\Support\MemberRoles;

/**
 * The catalog is managed by owners and managers of the business it belongs to.
 */
class CatalogPolicy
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

    public function update(User $user, Resource|Service|PricingRule $item): bool
    {
        return $this->memberRoles->canManage($user, $item->business);
    }

    /**
     * Only pricing rules are deleted; resources and services are switched off instead.
     */
    public function delete(User $user, PricingRule $rule): bool
    {
        return $this->memberRoles->canManage($user, $rule->business);
    }
}
