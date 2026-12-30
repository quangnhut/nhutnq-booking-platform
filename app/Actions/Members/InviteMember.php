<?php

namespace App\Actions\Members;

use App\Actions\Audit\RecordAudit;
use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use App\Notifications\AddedToBusiness;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds an existing user, found by email, to the business with a role and tells them by email.
 */
final class InviteMember
{
    public function __construct(private RecordAudit $recordAudit) {}

    public function handle(User $by, Business $business, string $email, MemberRole $role): User
    {
        $member = User::whereRaw('lower(email) = ?', [Str::lower($email)])->first();

        if ($member === null) {
            throw ValidationException::withMessages([
                'email' => __('No account uses this email. Ask them to register first.'),
            ]);
        }

        $alreadyMember = ValidationException::withMessages(['email' => __('This person is already a member.')]);

        if ($business->members()->whereKey($member->id)->exists()) {
            throw $alreadyMember;
        }

        try {
            DB::transaction(function () use ($by, $business, $member, $role) {
                $business->members()->attach($member, ['role' => $role->value]);

                $this->recordAudit->handle('member.added', $by, $member, ['role' => $role->value]);
            });
        } catch (UniqueConstraintViolationException) {
            // The same person was added by a parallel request.
            throw $alreadyMember;
        }

        $member->notify(new AddedToBusiness($business, $role));

        return $member;
    }
}
