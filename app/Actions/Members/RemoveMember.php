<?php

namespace App\Actions\Members;

use App\Actions\Audit\RecordAudit;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removes a member from the business. The last owner cannot be removed.
 */
final class RemoveMember
{
    public function __construct(
        private EnsureAnotherOwnerRemains $ensureAnotherOwnerRemains,
        private RecordAudit $recordAudit,
    ) {}

    public function handle(User $by, Business $business, User $member): void
    {
        DB::transaction(function () use ($by, $business, $member) {
            $this->ensureAnotherOwnerRemains->handle($business, $member);

            $role = $member->roleIn($business);
            $business->members()->detach($member->id);

            $this->recordAudit->handle('member.removed', $by, $member, ['role' => $role?->value]);
        });
    }
}
