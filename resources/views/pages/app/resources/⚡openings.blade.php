<?php

use App\Actions\Schedules\AddOpening;
use App\Actions\Schedules\DeleteScheduleException;
use App\Livewire\BusinessPage;
use App\Models\Resource;
use App\Models\ScheduleException;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Extra openings')] class extends BusinessPage {
    public Resource $resource;

    public string $date = '';
    public string $start = '';
    public string $end = '';

    public function mount(Resource $resource): void
    {
        $this->authorize('update', $resource);
    }

    /**
     * @return Collection<int, ScheduleException>
     */
    #[Computed]
    public function openings(): Collection
    {
        return $this->resource->openings()->where('date', '>=', $this->today())
            ->orderBy('date')->orderBy('start_time')->get();
    }

    public function add(AddOpening $addOpening): void
    {
        $this->authorize('update', $this->resource);

        $validated = $this->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->today()],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
        ]);

        $addOpening->handle(Auth::user(), $this->resource, $validated['date'], $validated['start'], $validated['end']);

        $this->reset('date', 'start', 'end');
        Flux::toast(variant: 'success', text: __('Extra opening added.'));
    }

    public function delete(int $openingId, DeleteScheduleException $deleteScheduleException): void
    {
        $this->authorize('update', $this->resource);

        $deleteScheduleException->handle(Auth::user(), $this->resource->openings()->findOrFail($openingId));

        Flux::toast(variant: 'success', text: __('Extra opening deleted.'));
    }

    private function today(): string
    {
        return CarbonImmutable::now($this->resource->location->timezone)->toDateString();
    }
}; ?>

<section class="w-full max-w-2xl">
    @include('partials.resource-schedule-nav', ['page' => 'openings'])

    <form wire:submit="add" class="my-6 space-y-6">
        <flux:text>{{ __('Extra hours on one date, besides the weekly hours. They do not apply on a holiday of the location.') }}</flux:text>

        <div class="grid items-start gap-6 sm:grid-cols-3">
            <flux:input wire:model="date" type="date" :label="__('Date')" required />
            <flux:input wire:model="start" type="time" :label="__('From')" required />
            <flux:input wire:model="end" type="time" :label="__('Until')" required />
        </div>

        <flux:button variant="primary" type="submit" data-test="add-opening-button">{{ __('Add extra opening') }}</flux:button>
    </form>

    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
            <flux:table.column>{{ __('Time') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse ($this->openings as $opening)
                <flux:table.row :key="$opening->id">
                    <flux:table.cell>{{ CarbonImmutable::parse($opening->date, 'UTC')->translatedFormat('D, j M Y') }}</flux:table.cell>
                    <flux:table.cell>{{ substr($opening->start_time, 0, 5) }}–{{ substr($opening->end_time, 0, 5) }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $opening->id }})" wire:confirm="{{ __('Delete this extra opening?') }}">
                            {{ __('Delete') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3">{{ __('No upcoming extra openings.') }}</flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>
</section>
