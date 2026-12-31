<?php

use App\Actions\PricingRules\DeletePricingRule;
use App\Domain\Pricing\Money;
use App\Livewire\BusinessPage;
use App\Models\PricingRule;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Pricing rules')] class extends BusinessPage {
    public function mount(): void
    {
        $this->authorize('viewAny', PricingRule::class);
    }

    /**
     * @return Collection<int, PricingRule>
     */
    #[Computed]
    public function rules(): Collection
    {
        return PricingRule::with('service', 'resource')->orderByDesc('priority')->orderBy('id')->get();
    }

    public function delete(int $ruleId, DeletePricingRule $deletePricingRule): void
    {
        $rule = PricingRule::findOrFail($ruleId);
        $this->authorize('delete', $rule);

        $deletePricingRule->handle(Auth::user(), $rule);

        Flux::toast(variant: 'success', text: __('Pricing rule deleted.'));
    }

    public function weekdays(PricingRule $rule): string
    {
        return collect($rule->weekdays)->map(fn (int $day) => CarbonImmutable::getDays()[$day % 7])
            ->map(fn (string $name) => __(substr($name, 0, 3)))->join(', ');
    }

    public function price(PricingRule $rule): string
    {
        return (new Money($rule->price, $this->business()->currency))->format();
    }
}; ?>

<section class="w-full">
    <div class="flex items-center justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Pricing rules') }}</flux:heading>
            <flux:subheading>{{ __('Different prices for certain days and times. When several rules match, the highest priority wins.') }}</flux:subheading>
        </div>
        <flux:button variant="primary" icon="plus" :href="route('app.pricing-rules.create')" wire:navigate>
            {{ __('Add rule') }}
        </flux:button>
    </div>

    <flux:table class="mt-6">
        <flux:table.columns>
            <flux:table.column>{{ __('Service') }}</flux:table.column>
            <flux:table.column>{{ __('Resource') }}</flux:table.column>
            <flux:table.column>{{ __('Days') }}</flux:table.column>
            <flux:table.column>{{ __('Time') }}</flux:table.column>
            <flux:table.column>{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Priority') }}</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->rules as $rule)
                <flux:table.row :key="$rule->id">
                    <flux:table.cell>{{ $rule->service?->name ?? __('Any') }}</flux:table.cell>
                    <flux:table.cell>{{ $rule->resource?->name ?? __('Any') }}</flux:table.cell>
                    <flux:table.cell>{{ $this->weekdays($rule) }}</flux:table.cell>
                    <flux:table.cell>{{ substr($rule->start_time, 0, 5) }}–{{ substr($rule->end_time, 0, 5) }}</flux:table.cell>
                    <flux:table.cell>{{ $this->price($rule) }}</flux:table.cell>
                    <flux:table.cell>{{ $rule->priority }}</flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" :href="route('app.pricing-rules.edit', $rule)" wire:navigate>
                            {{ __('Edit') }}
                        </flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="delete({{ $rule->id }})" wire:confirm="{{ __('Delete this pricing rule?') }}">
                            {{ __('Delete') }}
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</section>
