<?php

use App\Actions\Schedules\AddTimeOff;
use App\Actions\Schedules\DeleteTimeOff;
use App\Livewire\BusinessPage;
use App\Models\Resource;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Time off')] class extends BusinessPage {
    public Resource $resource;

    public string $startDate = '';
    public string $startTime = '';
    public string $endDate = '';
    public string $endTime = '';
    public string $reason = '';

    public function mount(Resource $resource): void
    {
        $this->authorize('update', $resource);
    }

    /**
     * @return Collection<int, TimeOff>
     */
    #[Computed]
    public function timeOff(): Collection
    {
        return $this->resource->timeOff()->where('ends_at', '>', now())->orderBy('starts_at')->get();
    }

    public function add(AddTimeOff $addTimeOff): void
    {
        $this->authorize('update', $this->resource);

        $validated = $this->validate([
            'startDate' => ['required', 'date_format:Y-m-d'],
            'startTime' => ['required', 'date_format:H:i'],
            'endDate' => ['required', 'date_format:Y-m-d'],
            'endTime' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $addTimeOff->handle(Auth::user(), $this->resource, [
            'start_date' => $validated['startDate'],
            'start_time' => $validated['startTime'],
            'end_date' => $validated['endDate'],
            'end_time' => $validated['endTime'],
            'reason' => $validated['reason'] ?: null,
        ]);

        $this->reset('startDate', 'startTime', 'endDate', 'endTime', 'reason');
        Flux::toast(variant: 'success', text: __('Time off added.'));
    }

    public function delete(int $timeOffId, DeleteTimeOff $deleteTimeOff): void
    {
        $this->authorize('update', $this->resource);

        $deleteTimeOff->handle(Auth::user(), $this->resource->timeOff()->findOrFail($timeOffId));

        Flux::toast(variant: 'success', text: __('Time off deleted.'));
    }

    public function local(CarbonImmutable $instant): string
    {
        return $instant->setTimezone($this->resource->location->timezone)->translatedFormat('D, j M Y H:i');
    }
}; ?>

<section class="w-full max-w-2xl">
    @include('partials.resource-schedule-nav', ['page' => 'time-off'])

    <form wire:submit="add" class="my-6 space-y-6">
        <flux:text>{{ __('No bookings are possible during time off. For whole days, end at 00:00 on the day after.') }}</flux:text>

        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:input wire:model="startDate" type="date" :label="__('Start date')" required />
            <flux:input wire:model="startTime" type="time" :label="__('Start time')" required />
            <flux:input wire:model="endDate" type="date" :label="__('End date')" required />
            <flux:input wire:model="endTime" type="time" :label="__('End time')" required />
        </div>
        <flux:input wire:model="reason" :label="__('Reason (optional)')" :description="__('Only owners and managers can see it.')" />

        <flux:button variant="primary" type="submit" data-test="add-time-off-button">{{ __('Add time off') }}</flux:button>
    </form>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('From') }}</flux:table.column>
            <flux:table.column>{{ __('Until') }}</flux:table.column>
            <flux:table.column>{{ __('Reason') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->timeOff as $timeOff)
                <flux:table.row :key="$timeOff->id">
                    <flux:table.cell>{{ $this->local($timeOff->starts_at) }}</flux:table.cell>
                    <flux:table.cell>{{ $this->local($timeOff->ends_at) }}</flux:table.cell>
                    <flux:table.cell>{{ $timeOff->reason }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $timeOff->id }})" wire:confirm="{{ __('Delete this time off?') }}">
                            {{ __('Delete') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4">{{ __('No upcoming time off.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
