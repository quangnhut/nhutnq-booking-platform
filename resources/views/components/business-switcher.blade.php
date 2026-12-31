@php($current = app(App\Support\CurrentBusiness::class))

@if ($current->has())
    <flux:dropdown position="bottom" align="start">
        <flux:button variant="ghost" icon-trailing="chevrons-up-down" class="w-full justify-between" data-test="business-switcher">
            {{ $current->get()->name }}
        </flux:button>

        <flux:menu>
            @foreach (auth()->user()->businesses()->orderBy('name')->get() as $business)
                <form method="POST" action="{{ route('businesses.switch', $business) }}">
                    @csrf
                    <flux:menu.item as="button" type="submit" class="w-full" :icon="$business->is($current->get()) ? 'check' : null">
                        {{ $business->name }}
                    </flux:menu.item>
                </form>
            @endforeach

            <flux:menu.separator />

            <flux:menu.item icon="plus" :href="route('onboarding')" wire:navigate>
                {{ __('New business') }}
            </flux:menu.item>
        </flux:menu>
    </flux:dropdown>
@endif
