<?php

use App\Models\Resource;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Resources')] class extends Component {
    public function mount(): void
    {
        $this->authorize('viewAny', Resource::class);
    }

    /**
     * @return Collection<int, Resource>
     */
    #[Computed]
    public function resources(): Collection
    {
        return Resource::with('location', 'user')->orderBy('name')->get();
    }
}; ?>

<section class="w-full">
    <div class="flex items-center justify-between">
        <flux:heading size="xl" level="1">{{ __('Resources') }}</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('app.resources.create')" wire:navigate>
            {{ __('Add resource') }}
        </flux:button>
    </div>

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>{{ __('Name') }}</flux:table.column>
            <flux:table.column>{{ __('Type') }}</flux:table.column>
            <flux:table.column>{{ __('Location') }}</flux:table.column>
            <flux:table.column>{{ __('Member') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->resources as $resource)
                <flux:table.row :key="$resource->id">
                    <flux:table.cell>{{ $resource->name }}</flux:table.cell>
                    <flux:table.cell>{{ __($resource->type->name) }}</flux:table.cell>
                    <flux:table.cell>{{ $resource->location->name }}</flux:table.cell>
                    <flux:table.cell>{{ $resource->user?->name }}</flux:table.cell>
                    <flux:table.cell>{{ $resource->is_active ? __('Active') : __('Inactive') }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" :href="route('app.resources.hours', $resource)" wire:navigate>
                            {{ __('Schedule') }}
                        </flux:button>
                        <flux:button size="sm" variant="ghost" :href="route('app.resources.edit', $resource)" wire:navigate>
                            {{ __('Edit') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</section>
