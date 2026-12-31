<?php

use App\Actions\Resources\CreateResource;
use App\Actions\Resources\UpdateResource;
use App\Enums\ResourceType;
use App\Livewire\BusinessPage;
use App\Models\Location;
use App\Models\Resource;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Resource')] class extends BusinessPage {
    public ?Resource $resource = null;

    public string $name = '';
    public string $type = 'staff';
    public string $locationId = '';
    public string $userId = '';
    public bool $isActive = true;

    public function mount(?Resource $resource = null): void
    {
        if ($resource?->exists) {
            $this->authorize('update', $resource);
            $this->resource = $resource;
            $this->name = $resource->name;
            $this->type = $resource->type->value;
            $this->locationId = $resource->location_id;
            $this->userId = (string) $resource->user_id;
            $this->isActive = $resource->is_active;
        } else {
            $this->authorize('create', Resource::class);
            $this->locationId = $this->locations->first()?->id ?? '';
        }
    }

    /**
     * @return Collection<int, Location>
     */
    #[Computed]
    public function locations(): Collection
    {
        return Location::orderBy('name')->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->business()->members()->orderBy('name')->get();
    }

    public function save(CreateResource $createResource, UpdateResource $updateResource): void
    {
        $this->resource
            ? $this->authorize('update', $this->resource)
            : $this->authorize('create', Resource::class);

        if ($this->type !== ResourceType::Staff->value) {
            $this->userId = '';
        }

        $businessId = $this->business()->id;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ResourceType::class)],
            'locationId' => ['required', 'string', Rule::exists('locations', 'id')->where('business_id', $businessId)],
            'userId' => [
                'nullable',
                'integer',
                Rule::exists('business_user', 'user_id')->where('business_id', $businessId),
                Rule::unique('resources', 'user_id')->where('business_id', $businessId)->ignore($this->resource?->id),
            ],
            'isActive' => ['boolean'],
        ], [
            'userId.unique' => __('This member is already linked to another resource.'),
        ]);

        $data = [
            'location_id' => $validated['locationId'],
            'type' => ResourceType::from($validated['type']),
            'name' => $validated['name'],
            'user_id' => $validated['userId'] === '' ? null : (int) $validated['userId'],
            'is_active' => $validated['isActive'],
        ];

        $this->resource
            ? $updateResource->handle(Auth::user(), $this->resource, $data)
            : $createResource->handle(Auth::user(), $data);

        Flux::toast(variant: 'success', text: __('Resource saved.'));

        $this->redirectRoute('app.resources.index', navigate: true);
    }
}; ?>

<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ $resource ? __('Edit resource') : __('Add resource') }}</flux:heading>
    <flux:subheading>{{ __('Anything that can only do one thing at a time: a person, room, court or device.') }}</flux:subheading>

    <form wire:submit="save" class="my-6 space-y-6">
        <flux:input wire:model="name" :label="__('Name')" required autofocus />

        <flux:select wire:model.live="type" :label="__('Type')">
            @foreach (ResourceType::cases() as $case)
                <flux:select.option :value="$case->value">{{ __($case->name) }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="locationId" :label="__('Location')">
            @foreach ($this->locations as $location)
                <flux:select.option :value="$location->id">{{ $location->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($type === ResourceType::Staff->value)
            <flux:select wire:model="userId" :label="__('Linked member')" :description="__('Lets this member see their own bookings.')">
                <flux:select.option value="">{{ __('None') }}</flux:select.option>
                @foreach ($this->members as $member)
                    <flux:select.option :value="$member->id">{{ $member->name }}</flux:select.option>
                @endforeach
            </flux:select>
        @endif

        <flux:switch wire:model="isActive" :label="__('Active')" :description="__('An inactive resource cannot be booked.')" />

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" data-test="save-resource-button">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('app.resources.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
