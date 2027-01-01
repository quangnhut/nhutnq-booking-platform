<?php

use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Locations')] class extends Component {
    public function mount(): void
    {
        $this->authorize('viewAny', Location::class);
    }

    /**
     * @return Collection<int, Location>
     */
    #[Computed]
    public function locations(): Collection
    {
        return Location::orderBy('name')->get();
    }
}; ?>

<section class="w-full">
    <div class="flex items-center justify-between">
        <flux:heading size="xl" level="1">{{ __('Locations') }}</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('app.locations.create')" wire:navigate>
            {{ __('Add location') }}
        </flux:button>
    </div>

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Address') }}</flux:table.column>
            <flux:table.column>{{ __('Timezone') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->locations as $location)
                <flux:table.row :key="$location->id">
                    <flux:table.cell>{{ $location->name }}</flux:table.cell>
                    <flux:table.cell>{{ $location->address }}</flux:table.cell>
                    <flux:table.cell>{{ $location->timezone }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" :href="route('app.locations.holidays', $location)" wire:navigate>
                            {{ __('Holidays') }}
                        </flux:button>
                        <flux:button size="sm" variant="ghost" :href="route('app.locations.edit', $location)" wire:navigate>
                            {{ __('Edit') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</section>
