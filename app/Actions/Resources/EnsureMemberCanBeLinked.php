<?php

namespace App\Actions\Resources;

use App\Models\Resource;
use App\Support\CurrentBusiness;
use Illuminate\Validation\ValidationException;

/**
 * Only a member of the business can be linked, and only to one resource.
 * Must run inside a transaction, before locking a resource: it takes the same lock on the
 * business row as removing a member, so neither can happen halfway through the other.
 */
final class EnsureMemberCanBeLinked
{
    public function __construct(private CurrentBusiness $currentBusiness) {}

    public function handle(int $userId, ?Resource $resource = null): void
    {
        $business = $this->currentBusiness->get();
        $business->newQuery()->whereKey($business->id)->lock('for no key update')->first();

        if ($business->members()->whereKey($userId)->doesntExist()) {
            throw ValidationException::withMessages(['userId' => __('This person is no longer a member.')]);
        }

        if (Resource::where('user_id', $userId)->whereKeyNot($resource?->id)->exists()) {
            throw ValidationException::withMessages(['userId' => __('This member is already linked to another resource.')]);
        }
    }
}
