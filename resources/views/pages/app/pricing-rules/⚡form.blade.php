<?php

use App\Actions\PricingRules\CreatePricingRule;
use App\Actions\PricingRules\UpdatePricingRule;
use App\Domain\Pricing\Money;
use App\Enums\Currency;
use App\Livewire\BusinessPage;
use App\Models\PricingRule;
use App\Models\Resource;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Pricing rule')] class extends BusinessPage {
    public ?PricingRule $pricingRule = null;

    public string $serviceId = '';
    public string $resourceId = '';

    /** @var list<int|string> ISO weekdays; checkboxes send strings */
    public array $weekdays = [];
    public string $startTime = '';
    public string $endTime = '';
    public string $price = '';
    public string $priority = '0';

    public function mount(?PricingRule $pricingRule = null): void
    {
        if ($pricingRule?->exists) {
            $this->authorize('update', $pricingRule);
            $this->pricingRule = $pricingRule;
            $this->serviceId = $pricingRule->service_id ?? '';
            $this->resourceId = $pricingRule->resource_id ?? '';
            $this->weekdays = array_map(strval(...), $pricingRule->weekdays);
            $this->startTime = substr($pricingRule->start_time, 0, 5);
            $this->endTime = substr($pricingRule->end_time, 0, 5);
            $this->price = $pricingRule->money()->toInput();
            $this->priority = (string) $pricingRule->priority;
        } else {
            $this->authorize('create', PricingRule::class);
        }
    }

    /**
     * @return Collection<int, Service>
     */
    #[Computed]
    public function services(): Collection
    {
        return Service::orderBy('name')->get();
    }

    /**
     * @return Collection<int, Resource>
     */
    #[Computed]
    public function resources(): Collection
    {
        return Resource::orderBy('name')->get();
    }

    public function save(CreatePricingRule $createPricingRule, UpdatePricingRule $updatePricingRule): void
    {
        $this->pricingRule
            ? $this->authorize('update', $this->pricingRule)
            : $this->authorize('create', PricingRule::class);

        $businessId = $this->business()->id;
        $currency = $this->currency();
        $price = Money::parse($this->price, $currency);

        $this->validate([
            'serviceId' => ['required_without:resourceId', 'nullable', 'string', Rule::exists('services', 'id')->where('business_id', $businessId)],
            'resourceId' => ['nullable', 'string', Rule::exists('resources', 'id')->where('business_id', $businessId)],
            'weekdays' => ['required', 'array'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', function (string $attribute, mixed $value, Closure $fail) {
                if ($value !== '00:00' && $value <= $this->startTime) {
                    $fail(__('The end must be after the start. Use 00:00 for midnight.'));
                }
            }],
            'price' => ['required', function (string $attribute, mixed $value, Closure $fail) use ($price, $currency) {
                if ($price === null) {
                    $fail(__('Enter a valid amount in :currency.', ['currency' => $currency->value]));
                }
            }],
            'priority' => ['required', 'integer', 'between:0,1000'],
        ], [
            'serviceId.required_without' => __('Choose a service, a resource, or both.'),
        ]);

        $weekdays = array_map(intval(...), array_values($this->weekdays));
        sort($weekdays);

        $data = [
            'service_id' => $this->serviceId ?: null,
            'resource_id' => $this->resourceId ?: null,
            'weekdays' => $weekdays,
            'start_time' => $this->startTime.':00',
            'end_time' => $this->endTime.':00',
            'price' => $price->amount,
            'priority' => (int) $this->priority,
        ];

        $this->pricingRule
            ? $updatePricingRule->handle(Auth::user(), $this->pricingRule, $data)
            : $createPricingRule->handle(Auth::user(), $data);

        Flux::toast(variant: 'success', text: __('Pricing rule saved.'));

        $this->redirectRoute('app.pricing-rules.index', navigate: true);
    }

    public function currency(): Currency
    {
        return $this->pricingRule?->currency ?? $this->business()->currency;
    }
}; ?>

<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ $pricingRule ? __('Edit pricing rule') : __('Add pricing rule') }}</flux:heading>

    <form wire:submit="save" class="my-6 space-y-6">
        <flux:select wire:model="serviceId" :label="__('Service')" :description="__('With “Any service”, the price is the same for every service that uses the resource, whatever its duration.')">
            <flux:select.option value="">{{ __('Any service') }}</flux:select.option>
            @foreach ($this->services as $service)
                <flux:select.option :value="$service->id">{{ $service->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="resourceId" :label="__('Resource')">
            <flux:select.option value="">{{ __('Any resource') }}</flux:select.option>
            @foreach ($this->resources as $resource)
                <flux:select.option :value="$resource->id">{{ $resource->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:checkbox.group wire:model="weekdays" :label="__('Days')">
            @foreach (range(1, 7) as $day)
                <flux:checkbox :value="(string) $day" :label="__(CarbonImmutable::getDays()[$day % 7])" />
            @endforeach
        </flux:checkbox.group>

        <div class="grid items-start gap-6 sm:grid-cols-2">
            <flux:input wire:model="startTime" type="time" :label="__('From')" required />
            <flux:input wire:model="endTime" type="time" :label="__('Until')" required />
        </div>
        <flux:text>{{ __('The booking\'s start time decides the price, in the location\'s local time. Until 00:00 means the end of the day.') }}</flux:text>

        <flux:input wire:model="price" inputmode="decimal" :label="__('Price (:currency)', ['currency' => $this->currency()->value])" required />
        <flux:input wire:model="priority" type="number" min="0" :label="__('Priority')" :description="__('When several rules match, the highest priority wins.')" required />

        <div class="flex items-center gap-4">
            <flux:button variant="primary" type="submit" data-test="save-pricing-rule-button">{{ __('Save') }}</flux:button>
            <flux:button variant="ghost" :href="route('app.pricing-rules.index')" wire:navigate>{{ __('Cancel') }}</flux:button>
        </div>
    </form>
</section>
