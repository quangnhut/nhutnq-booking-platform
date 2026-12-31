<?php

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Services')] class extends Component {
    public function mount(): void
    {
        $this->authorize('viewAny', Service::class);
    }

    /**
     * @return Collection<int, Service>
     */
    #[Computed]
    public function services(): Collection
    {
        return Service::with('requirements.resources.location')->orderBy('name')->get();
    }
}; ?>

<section class="w-full">
    <div class="flex items-center justify-between">
        <flux:heading size="xl" level="1">{{ __('Services') }}</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('app.services.create')" wire:navigate>
            {{ __('Add service') }}
        </flux:button>
    </div>

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Location') }}</flux:table.column>
            <flux:table.column>{{ __('Duration') }}</flux:table.column>
            <flux:table.column>{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->services as $service)
                <flux:table.row :key="$service->id">
                    <flux:table.cell>{{ $service->name }}</flux:table.cell>
                    <flux:table.cell>{{ $service->location()?->name }}</flux:table.cell>
                    <flux:table.cell>{{ __(':count min', ['count' => $service->duration_minutes]) }}</flux:table.cell>
                    <flux:table.cell>{{ $service->basePrice()->format() }}</flux:table.cell>
                    <flux:table.cell>{{ $service->is_active ? __('Active') : __('Inactive') }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" :href="route('app.services.edit', $service)" wire:navigate>
                            {{ __('Edit') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</section>
