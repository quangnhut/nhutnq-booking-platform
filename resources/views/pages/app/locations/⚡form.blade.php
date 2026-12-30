<?php

use App\Actions\Locations\CreateLocation;
use App\Actions\Locations\UpdateLocation;
use App\Models\Location;
use App\Support\CurrentBusiness;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Location')] class extends Component {
    public ?Location $location = null;

    public string $name = '';
    public string $address = '';
    public string $phone = '';
    public string $timezone = '';

    public function mount(CurrentBusiness $currentBusiness, ?Location $location = null): void
    {
        if ($location?->exists) {
            $this->authorize('update', $location);
            $this->location = $location;
            $this->name = $location->name;
            $this->address = $location->address ?? '';
            $this->phone = $location->phone ?? '';
            $this->timezone = $location->timezone;
        } else {
            $this->authorize('create', Location::class);
            $this->timezone = $currentBusiness->get()->timezone;
        }
    }

    public function save(CreateLocation $createLocation, UpdateLocation $updateLocation): void
    {
        $this->location
            ? $this->authorize('update', $this->location)
            : $this->authorize('create', Location::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'timezone' => ['required', 'timezone:all'],
        ]);

        $data = [
            'name' => $validated['name'],
            'address' => $validated['address'] ?: null,
            'phone' => $validated['phone'] ?: null,
            'timezone' => $validated['timezone'],
        ];

        $this->location
            ? $updateLocation->handle(Auth::user(), $this->location, $data)
            : $createLocation->handle(Auth::user(), $data);

        Flux::toast(variant: 'success', text: __('Location saved.'));

        $this->redirectRoute('app.locations.index', navigate: true);
    }
}; ?>

<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ $location ? __('Edit location') : __('Add location') }}</flux:heading>

    <form wire:submit="save" class="my-6 space-y-6">
        <flux:input wire:model="name" :label="__('Name')" required autofocus />
        <flux:input wire:model="address" :label="__('Address')" />
        <flux:input wire:model="phone" :label="__('Phone')" type="tel" />

        <flux:select wire:model="timezone" :label="__('Timezone')">
            @foreach (DateTimeZone::listIdentifiers() as $zone)
                <flux:select.option :value="$zone">{{ $zone }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" data-test="save-location-button">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('app.locations.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
