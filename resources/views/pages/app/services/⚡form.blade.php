<?php

use App\Actions\Services\CreateService;
use App\Actions\Services\UpdateService;
use App\Domain\Pricing\Money;
use App\Enums\Currency;
use App\Enums\DepositType;
use App\Livewire\BusinessPage;
use App\Models\Location;
use App\Models\Resource;
use App\Models\Service;
use App\Models\ServiceRequirement;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Service')] class extends BusinessPage {
    public ?Service $service = null;

    // Number fields are strings so an emptied field is a validation error, not a type error.
    public string $name = '';
    public string $durationMinutes = '60';
    public string $bufferBefore = '0';
    public string $bufferAfter = '0';
    public string $slotIntervalMinutes = '30';
    public string $price = '';
    public string $depositType = 'none';
    public string $depositValue = '';
    public string $minNoticeMinutes = '';
    public string $maxAdvanceDays = '';
    public bool $requiresApproval = false;
    public bool $isActive = true;

    /** Which location's resources to choose from. */
    public string $locationId = '';

    /** @var list<array{label: string, quantity: int|string, resourceIds: list<string>}> */
    public array $requirements = [];

    public function mount(?Service $service = null): void
    {
        if ($service?->exists) {
            $this->authorize('update', $service);
            $this->service = $service;
            $this->name = $service->name;
            $this->durationMinutes = (string) $service->duration_minutes;
            $this->bufferBefore = (string) $service->buffer_before;
            $this->bufferAfter = (string) $service->buffer_after;
            $this->slotIntervalMinutes = (string) $service->slot_interval_minutes;
            $this->price = $service->basePrice()->toInput();
            $this->depositType = $service->deposit_type->value;
            $this->depositValue = match ($service->deposit_type) {
                DepositType::None => '',
                DepositType::Fixed => (new Money($service->deposit_value, $service->currency))->toInput(),
                DepositType::Percent => (string) $service->deposit_value,
            };
            $this->minNoticeMinutes = (string) $service->min_notice_minutes;
            $this->maxAdvanceDays = (string) $service->max_advance_days;
            $this->requiresApproval = $service->requires_approval;
            $this->isActive = $service->is_active;
            $this->locationId = $service->location()?->id ?? '';
            $this->requirements = $service->requirements
                ->map(fn (ServiceRequirement $requirement) => [
                    'label' => $requirement->label,
                    'quantity' => $requirement->quantity,
                    'resourceIds' => $requirement->resources->pluck('id')->all(),
                ])->all();
        } else {
            $this->authorize('create', Service::class);
            $this->locationId = $this->locations->first()?->id ?? '';
            $this->addRequirement();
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
     * @return Collection<int, Resource>
     */
    #[Computed]
    public function resources(): Collection
    {
        return Resource::where('location_id', $this->locationId)->orderBy('name')->get();
    }

    public function updatedLocationId(): void
    {
        foreach (array_keys($this->requirements) as $index) {
            $this->requirements[$index]['resourceIds'] = [];
        }
    }

    public function addRequirement(): void
    {
        $this->requirements[] = ['label' => '', 'quantity' => 1, 'resourceIds' => []];
    }

    public function removeRequirement(int $index): void
    {
        unset($this->requirements[$index]);
        $this->requirements = array_values($this->requirements);
        $this->resetValidation();
    }

    public function save(CreateService $createService, UpdateService $updateService): void
    {
        $this->service
            ? $this->authorize('update', $this->service)
            : $this->authorize('create', Service::class);

        $this->requirements = array_values($this->requirements);

        $price = Money::parse($this->price, $this->currency());
        $depositType = DepositType::tryFrom($this->depositType);
        $fixedDeposit = Money::parse($this->depositValue, $this->currency());

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'durationMinutes' => ['required', 'integer', 'between:5,1440'],
            'bufferBefore' => ['required', 'integer', 'between:0,480'],
            'bufferAfter' => ['required', 'integer', 'between:0,480'],
            'slotIntervalMinutes' => ['required', 'integer', 'between:5,1440'],
            'price' => ['required', function (string $attribute, mixed $value, Closure $fail) use ($price) {
                if ($price === null) {
                    $fail(__('Enter a valid amount in :currency.', ['currency' => $this->currency()->value]));
                }
            }],
            'depositType' => ['required', Rule::enum(DepositType::class)],
            'depositValue' => match ($depositType) {
                DepositType::Fixed => ['required', function (string $attribute, mixed $value, Closure $fail) use ($fixedDeposit) {
                    if ($fixedDeposit === null) {
                        $fail(__('Enter a valid amount in :currency.', ['currency' => $this->currency()->value]));
                    }
                }],
                DepositType::Percent => ['required', 'integer'],
                default => [],
            },
            'minNoticeMinutes' => ['nullable', 'integer', 'between:0,43200'],
            'maxAdvanceDays' => ['nullable', 'integer', 'between:1,730'],
            'requiresApproval' => ['boolean'],
            'isActive' => ['boolean'],
            'requirements' => ['array', 'max:10'],
            'requirements.*.label' => ['required', 'string', 'max:255'],
            'requirements.*.quantity' => ['required', 'integer', 'between:1,50'],
            'requirements.*.resourceIds' => ['present', 'array'],
            'requirements.*.resourceIds.*' => ['string'],
        ], attributes: [
            'requirements.*.label' => __('label'),
            'requirements.*.quantity' => __('quantity'),
        ]);

        $data = [
            'name' => $validated['name'],
            'duration_minutes' => (int) $validated['durationMinutes'],
            'buffer_before' => (int) $validated['bufferBefore'],
            'buffer_after' => (int) $validated['bufferAfter'],
            'slot_interval_minutes' => (int) $validated['slotIntervalMinutes'],
            'price' => $price->amount,
            'deposit_type' => $depositType,
            'deposit_value' => match ($depositType) {
                DepositType::None => 0,
                DepositType::Fixed => $fixedDeposit->amount,
                DepositType::Percent => (int) $this->depositValue,
            },
            'min_notice_minutes' => $this->minNoticeMinutes === '' ? null : (int) $this->minNoticeMinutes,
            'max_advance_days' => $this->maxAdvanceDays === '' ? null : (int) $this->maxAdvanceDays,
            'requires_approval' => $validated['requiresApproval'],
            'is_active' => $validated['isActive'],
        ];

        $requirements = array_map(fn (array $requirement) => [
            'label' => $requirement['label'],
            'quantity' => (int) $requirement['quantity'],
            'resource_ids' => $requirement['resourceIds'],
        ], $this->requirements);

        $this->service
            ? $updateService->handle(Auth::user(), $this->service, $data, $requirements)
            : $createService->handle(Auth::user(), $data, $requirements);

        Flux::toast(variant: 'success', text: __('Service saved.'));

        $this->redirectRoute('app.services.index', navigate: true);
    }

    public function currency(): Currency
    {
        return $this->service?->currency ?? $this->business()->currency;
    }
}; ?>

<section class="w-full max-w-2xl">
    <flux:heading size="xl" level="1">{{ $service ? __('Edit service') : __('Add service') }}</flux:heading>

    <form wire:submit="save" class="my-6 space-y-6">
        <flux:input wire:model="name" :label="__('Name')" required autofocus />

        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:input wire:model="durationMinutes" type="number" min="5" :label="__('Duration (minutes)')" required />
            <flux:input wire:model="slotIntervalMinutes" type="number" min="5" :label="__('Offer a start time every (minutes)')" required />
            <flux:input wire:model="bufferBefore" type="number" min="0" :label="__('Buffer before (minutes)')" required />
            <flux:input wire:model="bufferAfter" type="number" min="0" :label="__('Buffer after (minutes)')" required />
        </div>

        <flux:input wire:model="price" inputmode="decimal" :label="__('Price (:currency)', ['currency' => $this->currency()->value])" required />

        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:select wire:model.live="depositType" :label="__('Deposit')">
                <flux:select.option value="none">{{ __('No deposit') }}</flux:select.option>
                <flux:select.option value="fixed">{{ __('Fixed amount') }}</flux:select.option>
                <flux:select.option value="percent">{{ __('Percentage of the price') }}</flux:select.option>
            </flux:select>

            @if ($depositType !== 'none')
                <flux:input
                    wire:model="depositValue"
                    inputmode="decimal"
                    :label="$depositType === 'percent' ? __('Deposit (%)') : __('Deposit (:currency)', ['currency' => $this->currency()->value])"
                    required
                />
            @endif
        </div>

        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:input wire:model="minNoticeMinutes" type="number" min="0" :label="__('Minimum notice (minutes)')" :placeholder="__('Default: :value', ['value' => $this->business()->bookingPolicy()->minNoticeMinutes])" />
            <flux:input wire:model="maxAdvanceDays" type="number" min="1" :label="__('Book up to (days ahead)')" :placeholder="__('Default: :value', ['value' => $this->business()->bookingPolicy()->maxAdvanceDays])" />
        </div>

        <flux:switch wire:model="requiresApproval" :label="__('Bookings need approval')" />
        <flux:switch wire:model="isActive" :label="__('Active')" :description="__('An inactive service cannot be booked.')" />

        <flux:separator />

        <div>
            <flux:heading size="lg" level="2">{{ __('What this service needs') }}</flux:heading>
            <flux:subheading>{{ __('Each requirement is a group of interchangeable resources, for example 1 of: Dr. A, Dr. B.') }}</flux:subheading>
        </div>

        <flux:select wire:model.live="locationId" :label="__('Location')" :description="__('A service runs at one location. Changing it clears the chosen resources.')">
            @foreach ($this->locations as $location)
                <flux:select.option :value="$location->id">{{ $location->name }}</flux:select.option>
            @endforeach
        </flux:select>

        @foreach ($requirements as $index => $requirement)
            <div wire:key="requirement-{{ $index }}" class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                <div class="flex items-start gap-4">
                    <flux:input wire:model="requirements.{{ $index }}.label" :label="__('Label')" :placeholder="__('Doctor')" class="flex-1" />
                    <flux:input wire:model="requirements.{{ $index }}.quantity" type="number" min="1" :label="__('How many')" class="max-w-28" />
                </div>

                {{-- Keyed by location so new checkboxes come with their own labels. --}}
                <div wire:key="requirement-{{ $index }}-{{ $locationId }}">
                    <flux:checkbox.group wire:model="requirements.{{ $index }}.resourceIds" :label="__('Choose from')">
                        @forelse ($this->resources as $resource)
                            <flux:checkbox
                                wire:key="requirement-{{ $index }}-{{ $resource->id }}"
                                :value="$resource->id"
                                :label="$resource->is_active ? $resource->name : __(':name (inactive)', ['name' => $resource->name])"
                            />
                        @empty
                            <flux:text>{{ __('This location has no resources yet.') }}</flux:text>
                        @endforelse
                    </flux:checkbox.group>
                </div>

                <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeRequirement({{ $index }})">
                    {{ __('Remove') }}
                </flux:button>
            </div>
        @endforeach

        <flux:error name="requirements" :nested="false" />

        <flux:button size="sm" icon="plus" wire:click="addRequirement">{{ __('Add requirement') }}</flux:button>

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" data-test="save-service-button">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('app.services.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
