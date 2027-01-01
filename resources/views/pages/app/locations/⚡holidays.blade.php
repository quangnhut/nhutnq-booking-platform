<?php

use App\Actions\Schedules\AddHolidays;
use App\Actions\Schedules\DeleteScheduleException;
use App\Livewire\BusinessPage;
use App\Models\Location;
use App\Models\ScheduleException;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Holidays')] class extends BusinessPage {
    public Location $location;

    public string $from = '';
    public string $until = '';
    public string $name = '';

    public function mount(Location $location): void
    {
        $this->authorize('update', $location);
    }

    /**
     * @return Collection<int, ScheduleException>
     */
    #[Computed]
    public function holidays(): Collection
    {
        return $this->location->holidays()->where('date', '>=', $this->today())->orderBy('date')->get();
    }

    public function add(AddHolidays $addHolidays): void
    {
        $this->authorize('update', $this->location);

        $validated = $this->validate([
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->today()],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'name' => ['nullable', 'string', 'max:255'],
        ], attributes: ['from' => __('first day'), 'until' => __('last day')]);

        $addHolidays->handle(
            Auth::user(),
            $this->location,
            $validated['from'],
            $validated['until'] ?: $validated['from'],
            $validated['name'] ?: null,
        );

        $this->reset('from', 'until', 'name');
        Flux::toast(variant: 'success', text: __('Holiday added.'));
    }

    public function delete(int $holidayId, DeleteScheduleException $deleteScheduleException): void
    {
        $this->authorize('update', $this->location);

        $deleteScheduleException->handle(Auth::user(), $this->location->holidays()->findOrFail($holidayId));

        Flux::toast(variant: 'success', text: __('Holiday deleted.'));
    }

    private function today(): string
    {
        return CarbonImmutable::now($this->location->timezone)->toDateString();
    }
}; ?>

<section class="w-full max-w-2xl">
    <flux:heading size="xl" level="1">{{ __('Holidays of :location', ['location' => $location->name]) }}</flux:heading>
    <flux:subheading>{{ __('Nobody at this location can be booked on these days.') }}</flux:subheading>

    <form wire:submit="add" class="my-6 space-y-6">
        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:input wire:model="from" type="date" :label="__('First day')" required />
            <flux:input wire:model="until" type="date" :label="__('Last day (optional)')" />
        </div>
        <flux:input wire:model="name" :label="__('Name (optional)')" :placeholder="__('New Year')" />

        <flux:button variant="primary" type="submit" data-test="add-holiday-button">{{ __('Add holiday') }}</flux:button>
    </form>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->holidays as $holiday)
                <flux:table.row :key="$holiday->id">
                    <flux:table.cell>{{ CarbonImmutable::parse($holiday->date, 'UTC')->translatedFormat('D, j M Y') }}</flux:table.cell>
                    <flux:table.cell>{{ $holiday->name }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $holiday->id }})" wire:confirm="{{ __('Delete this holiday?') }}">
                            {{ __('Delete') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3">{{ __('No upcoming holidays.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
