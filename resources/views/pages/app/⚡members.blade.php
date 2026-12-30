<?php

use App\Actions\Members\ChangeMemberRole;
use App\Actions\Members\InviteMember;
use App\Actions\Members\RemoveMember;
use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use App\Support\CurrentBusiness;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Members')] class extends Component {
    public string $email = '';
    public string $role = 'staff';

    public function mount(): void
    {
        $this->authorize('manageMembers', $this->business());
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->business()->members()->orderBy('name')->get();
    }

    public function invite(InviteMember $inviteMember): void
    {
        $this->authorize('manageMembers', $this->business());

        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::enum(MemberRole::class)],
        ]);

        $inviteMember->handle(Auth::user(), $this->business(), $this->email, MemberRole::from($this->role));

        $this->reset('email', 'role');
        Flux::toast(variant: 'success', text: __('Member added.'));
    }

    public function changeRole(int $userId, string $role, ChangeMemberRole $changeMemberRole): void
    {
        $this->authorize('manageMembers', $this->business());

        $changeMemberRole->handle(Auth::user(), $this->business(), $this->member($userId), MemberRole::from($role));
    }

    public function remove(int $userId, RemoveMember $removeMember): void
    {
        $this->authorize('manageMembers', $this->business());

        $removeMember->handle(Auth::user(), $this->business(), $this->member($userId));
    }

    private function business(): Business
    {
        return app(CurrentBusiness::class)->get();
    }

    /**
     * A member of the current business; anyone else is a 404.
     */
    private function member(int $userId): User
    {
        return $this->business()->members()->whereKey($userId)->firstOrFail();
    }
}; ?>

<section class="w-full">
    <flux:heading size="xl" level="1">{{ __('Members') }}</flux:heading>

    <form wire:submit="invite" class="mt-6 flex max-w-2xl items-end gap-4">
        <flux:input wire:model="email" :label="__('Email')" type="email" class="flex-1" required />
        <flux:select wire:model="role" :label="__('Role')" class="w-40">
            @foreach (MemberRole::cases() as $case)
                <flux:select.option :value="$case->value">{{ __($case->name) }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:button variant="primary" type="submit" data-test="invite-member-button">{{ __('Add member') }}</flux:button>
    </form>

    <flux:error name="member" class="mt-4" />

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Email') }}</flux:table.column>
            <flux:table.column>{{ __('Role') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->members as $member)
                <flux:table.row :key="$member->id">
                    <flux:table.cell>{{ $member->name }}</flux:table.cell>
                    <flux:table.cell>{{ $member->email }}</flux:table.cell>
                    <flux:table.cell>{{ __($member->membership->role->name) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:dropdown align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" />
                            <flux:menu>
                                @foreach (MemberRole::cases() as $case)
                                    @unless ($case === $member->membership->role)
                                        <flux:menu.item wire:click="changeRole({{ $member->id }}, '{{ $case->value }}')">
                                            {{ __('Make :role', ['role' => __($case->name)]) }}
                                        </flux:menu.item>
                                    @endunless
                                @endforeach
                                <flux:menu.separator />
                                <flux:menu.item variant="danger" wire:click="remove({{ $member->id }})" wire:confirm="{{ __('Remove this member?') }}">
                                    {{ __('Remove') }}
                                </flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</section>
