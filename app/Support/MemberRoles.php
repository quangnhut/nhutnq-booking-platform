<?php

namespace App\Support;

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;

/**
 * Members' roles for permission checks, looked up once per request.
 *
 * Bound as a scoped singleton, and cleared whenever a membership changes. Actions that
 * must see the latest role inside a transaction use User::roleIn() instead.
 */
final class MemberRoles
{
    /** @var array<string, MemberRole|null> */
    private array $roles = [];

    public function of(User $user, Business $business): ?MemberRole
    {
        $key = "{$business->id}:{$user->id}";

        if (! array_key_exists($key, $this->roles)) {
            $this->roles[$key] = $user->roleIn($business);
        }

        return $this->roles[$key];
    }

    /**
     * Owners and managers run the business; staff do not.
     */
    public function canManage(User $user, Business $business): bool
    {
        return in_array($this->of($user, $business), [MemberRole::Owner, MemberRole::Manager], true);
    }

    public function forget(): void
    {
        $this->roles = [];
    }
}
