<?php

use App\Actions\Businesses\UpdateBookingSettings;
use App\Domain\Policies\BookingPolicy;
use App\Models\Business;
use App\Support\CurrentBusiness;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Booking rules')] class extends Component {
    public int $holdMinutes;
    public int $minNoticeMinutes;
    public int $maxAdvanceDays;
    public int $cancelFreeUntilHours;
    public int $rescheduleUntilHours;

    /** Comma-separated minutes before the start, e.g. "1440, 120". */
    public string $reminderMinutes;

    public function mount(): void
    {
        $this->authorize('manageSettings', $this->business());

        $policy = $this->business()->bookingPolicy();
        $this->holdMinutes = $policy->holdMinutes;
        $this->minNoticeMinutes = $policy->minNoticeMinutes;
        $this->maxAdvanceDays = $policy->maxAdvanceDays;
        $this->cancelFreeUntilHours = $policy->cancelFreeUntilHours;
        $this->rescheduleUntilHours = $policy->rescheduleUntilHours;
        $this->reminderMinutes = implode(', ', $policy->reminderMinutes);
    }

    public function save(UpdateBookingSettings $updateBookingSettings): void
    {
        $this->authorize('manageSettings', $this->business());

        $this->validate([
            'holdMinutes' => ['required', 'integer', 'between:1,60'],
            'minNoticeMinutes' => ['required', 'integer', 'between:0,43200'],
            'maxAdvanceDays' => ['required', 'integer', 'between:1,730'],
            'cancelFreeUntilHours' => ['required', 'integer', 'between:0,720'],
            'rescheduleUntilHours' => ['required', 'integer', 'between:0,720'],
            'reminderMinutes' => ['nullable', 'string', 'regex:/^\s*[1-9]\d{0,4}(\s*,\s*[1-9]\d{0,4}){0,4}\s*$/'],
        ], [
            'reminderMinutes.regex' => __('Enter up to 5 whole numbers of minutes, separated by commas.'),
        ]);

        $reminders = $this->reminderMinutes === ''
            ? []
            : array_values(array_unique(array_map('intval', explode(',', $this->reminderMinutes))));
        rsort($reminders);

        $updateBookingSettings->handle(Auth::user(), $this->business(), new BookingPolicy(
            holdMinutes: $this->holdMinutes,
            minNoticeMinutes: $this->minNoticeMinutes,
            maxAdvanceDays: $this->maxAdvanceDays,
            cancelFreeUntilHours: $this->cancelFreeUntilHours,
            rescheduleUntilHours: $this->rescheduleUntilHours,
            reminderMinutes: $reminders,
        ));

        $this->reminderMinutes = implode(', ', $reminders);
        Flux::toast(variant: 'success', text: __('Booking rules saved.'));
    }

    private function business(): Business
    {
        return app(CurrentBusiness::class)->get();
    }
}; ?>

<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ __('Booking rules') }}</flux:heading>
    <flux:subheading>{{ __('Defaults for every service. Some services can override them later.') }}</flux:subheading>

    <form wire:submit="save" class="my-6 space-y-6">
        <flux:input wire:model="holdMinutes" type="number" min="1" :label="__('Hold a slot for (minutes)')" :description="__('How long a chosen time stays reserved while the customer checks out.')" />
        <flux:input wire:model="minNoticeMinutes" type="number" min="0" :label="__('Minimum notice (minutes)')" :description="__('Customers cannot book later than this before the start.')" />
        <flux:input wire:model="maxAdvanceDays" type="number" min="1" :label="__('Book up to (days ahead)')" />
        <flux:input wire:model="cancelFreeUntilHours" type="number" min="0" :label="__('Free cancellation until (hours before)')" />
        <flux:input wire:model="rescheduleUntilHours" type="number" min="0" :label="__('Rescheduling allowed until (hours before)')" />
        <flux:input wire:model="reminderMinutes" :label="__('Reminders (minutes before)')" :description="__('For example 1440, 120 sends reminders 24 hours and 2 hours before. Leave empty for none.')" />

        <flux:button variant="primary" type="submit" data-test="save-booking-rules-button">{{ __('Save') }}</flux:button>
    </form>
</section>
