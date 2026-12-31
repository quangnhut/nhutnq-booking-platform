<?php

namespace App\Actions\Members;

use App\Actions\Audit\RecordAudit;
use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Changes a member's role. The last owner cannot be demoted.
 */
final class ChangeMemberRole
{
    public function __construct(
        private EnsureAnotherOwnerRemains $ensureAnotherOwnerRemains,
        private RecordAudit $recordAudit,
    ) {}

    public function handle(User $by, Business $business, User $member, MemberRole $role): void
    {
        DB::transaction(function () use ($by, $business, $member, $role) {
            if ($role !== MemberRole::Owner) {
                $this->ensureAnotherOwnerRemains->handle($business, $member);
            }

            $from = $member->roleIn($business);

            if ($from === $role) {
                return;
            }

            $business->members()->updateExistingPivot($member->id, ['role' => $role->value]);

            $this->recordAudit->handle('member.role_changed', $by, $member, [
                'from' => $from?->value,
                'to' => $role->value,
            ]);
        });
    }
}
