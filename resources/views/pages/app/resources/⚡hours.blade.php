<?php

use App\Actions\Schedules\SetWeeklyHours;
use App\Livewire\BusinessPage;
use App\Models\Resource;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;

new #[Title('Weekly hours')] class extends BusinessPage {
    public Resource $resource;

    /** @var array<int, list<array{start: string, end: string}>> ranges by ISO weekday */
    public array $days = [];

    public function mount(Resource $resource): void
    {
        $this->authorize('update', $resource);

        $saved = $resource->schedules()->whereNull('effective_from')->whereNull('effective_until')
            ->orderBy('start_time')->get()->groupBy('weekday');

        foreach (range(1, 7) as $weekday) {
            $this->days[$weekday] = $saved->get($weekday, collect())->map(fn (Schedule $schedule) => [
                'start' => substr($schedule->start_time, 0, 5),
                'end' => substr($schedule->end_time, 0, 5),
            ])->all();
        }
    }

    public function addRange(int $weekday): void
    {
        abort_unless(isset($this->days[$weekday]), 404);

        $this->days[$weekday][] = ['start' => '', 'end' => ''];
    }

    public function removeRange(int $weekday, int $index): void
    {
        unset($this->days[$weekday][$index]);
        $this->days[$weekday] = array_values($this->days[$weekday]);
        $this->resetErrorBag();
    }

    /**
     * Gives Tuesday to Friday the same hours as Monday. Nothing is saved yet.
     */
    public function copyMonday(): void
    {
        foreach (range(2, 5) as $weekday) {
            $this->days[$weekday] = $this->days[1];
        }

        $this->resetErrorBag();
    }

    public function save(SetWeeklyHours $setWeeklyHours): void
    {
        $this->authorize('update', $this->resource);

        $this->validate([
            'days' => ['required', 'array:1,2,3,4,5,6,7'],
            'days.*' => ['array', 'list'],
            'days.*.*' => ['array'],
            'days.*.*.start' => ['required', 'date_format:H:i'],
            'days.*.*.end' => ['required', 'date_format:H:i'],
        ], attributes: ['days.*.*.start' => __('start'), 'days.*.*.end' => __('end')]);

        $setWeeklyHours->handle(Auth::user(), $this->resource, $this->days);

        Flux::toast(variant: 'success', text: __('Weekly hours saved.'));
    }
}; ?>

<section class="w-full max-w-2xl">
    @include('partials.resource-schedule-nav', ['page' => 'hours'])

    <form wire:submit="save" class="my-6 space-y-6">
        @foreach (range(1, 7) as $weekday)
            <div wire:key="day-{{ $weekday }}" class="grid gap-3 border-b border-zinc-200 pb-4 sm:grid-cols-[8rem_1fr] dark:border-zinc-700">
                <flux:heading class="sm:pt-2">{{ __(CarbonImmutable::getDays()[$weekday % 7]) }}</flux:heading>

                <div class="space-y-3">
                    @forelse ($days[$weekday] as $index => $range)
                        <div wire:key="range-{{ $weekday }}-{{ $index }}">
                            <div class="flex items-center gap-3">
                                <flux:input wire:model="days.{{ $weekday }}.{{ $index }}.start" type="time" :aria-label="__('From')" required />
                                <span>–</span>
                                <flux:input wire:model="days.{{ $weekday }}.{{ $index }}.end" type="time" :aria-label="__('Until')" required />
                                <flux:button wire:click="removeRange({{ $weekday }}, {{ $index }})" variant="ghost" icon="x-mark" :aria-label="__('Remove these hours')" />
                            </div>
                            <flux:error name="days.{{ $weekday }}.{{ $index }}.start" />
                            <flux:error name="days.{{ $weekday }}.{{ $index }}.end" />
                        </div>
                    @empty
                        <flux:text class="sm:pt-2">{{ __('Day off') }}</flux:text>
                    @endforelse

                    <div class="flex gap-3">
                        <flux:button wire:click="addRange({{ $weekday }})" size="sm" icon="plus">{{ __('Add hours') }}</flux:button>
                        @if ($weekday === 1)
                            <flux:button wire:click="copyMonday" size="sm" variant="ghost">{{ __('Copy Monday to all weekdays') }}</flux:button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        <flux:text>{{ __('Use 00:00 as the end for midnight. For a night shift, add hours on both days.') }}</flux:text>

        <flux:button variant="primary" type="submit" data-test="save-hours-button">{{ __('Save') }}</flux:button>
    </form>
</section>
