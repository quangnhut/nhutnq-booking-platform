<?php

use App\Actions\Businesses\CreateBusiness;
use App\Enums\BusinessLocale;
use App\Enums\BusinessVertical;
use App\Enums\Currency;
use App\Http\Middleware\SetCurrentBusiness;
use App\Rules\ValidSlug;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Create your business')] class extends Component {
    public string $name = '';
    public string $slug = '';
    public string $vertical = 'clinic';
    public string $timezone = 'Asia/Ho_Chi_Minh';
    public string $currency = 'VND';
    public string $locale = 'vi';
    public string $locationName = '';
    public string $locationAddress = '';

    /**
     * Suggest a slug from the name until the owner edits the slug themselves.
     */
    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    /**
     * Create the business, its owner membership and first location, then open it.
     */
    public function create(CreateBusiness $createBusiness): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', new ValidSlug, Rule::unique('businesses', 'slug')],
            'vertical' => ['required', Rule::enum(BusinessVertical::class)],
            'timezone' => ['required', 'timezone:all'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'locale' => ['required', Rule::enum(BusinessLocale::class)],
            'locationName' => ['required', 'string', 'max:255'],
            'locationAddress' => ['nullable', 'string', 'max:255'],
        ]);

        $business = $createBusiness->handle(Auth::user(), [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'vertical' => $validated['vertical'],
            'timezone' => $validated['timezone'],
            'currency' => $validated['currency'],
            'locale' => $validated['locale'],
            'location_name' => $validated['locationName'],
            'location_address' => $validated['locationAddress'] ?: null,
        ]);

        session()->put(SetCurrentBusiness::SESSION_KEY, $business->id);

        $this->redirectRoute('dashboard', navigate: true);
    }
}; ?>

<section class="w-full max-w-lg">
    <flux:heading size="xl" level="1">{{ __('Create your business') }}</flux:heading>
    <flux:subheading>{{ __('You can add more locations later.') }}</flux:subheading>

    <form wire:submit="create" class="my-6 space-y-6">
        <flux:input wire:model.live.debounce.400ms="name" :label="__('Business name')" required autofocus />
        <flux:input wire:model="slug" :label="__('Booking page address')" :description="url('/b').'/'.$slug" required />

        <flux:select wire:model="vertical" :label="__('Type of business')">
            @foreach (App\Enums\BusinessVertical::cases() as $case)
                <flux:select.option :value="$case->value">{{ __(Str::headline($case->name)) }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="timezone" :label="__('Timezone')">
            @foreach (DateTimeZone::listIdentifiers() as $zone)
                <flux:select.option :value="$zone">{{ $zone }}</flux:select.option>
            @endforeach
        </flux:select>

        <div class="grid grid-cols-2 gap-4">
            <flux:select wire:model="currency" :label="__('Currency')">
                @foreach (App\Enums\Currency::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->value }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:select wire:model="locale" :label="__('Language')">
                <flux:select.option value="vi">Tiếng Việt</flux:select.option>
                <flux:select.option value="en">English</flux:select.option>
            </flux:select>
        </div>

        <flux:separator />

        <flux:input wire:model="locationName" :label="__('First location name')" required />
        <flux:input wire:model="locationAddress" :label="__('Address')" />

        <flux:button variant="primary" type="submit" class="w-full" data-test="create-business-button">
            {{ __('Create business') }}
        </flux:button>
    </form>
</section>
