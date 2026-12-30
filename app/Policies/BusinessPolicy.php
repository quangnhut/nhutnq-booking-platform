<?php

namespace App\Policies;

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
}
