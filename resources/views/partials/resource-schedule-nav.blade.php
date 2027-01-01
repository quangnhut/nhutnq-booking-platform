<flux:heading size="xl" level="1">{{ $resource->name }}</flux:heading>
<flux:subheading>{{ __('Times are in the timezone of :location (:timezone).', ['location' => $resource->location->name, 'timezone' => $resource->location->timezone]) }}</flux:subheading>

<flux:navbar class="mt-4">
    <flux:navbar.item :href="route('app.resources.hours', $resource)" :current="$page === 'hours'" wire:navigate>{{ __('Weekly hours') }}</flux:navbar.item>
    <flux:navbar.item :href="route('app.resources.openings', $resource)" :current="$page === 'openings'" wire:navigate>{{ __('Extra openings') }}</flux:navbar.item>
    <flux:navbar.item :href="route('app.resources.time-off', $resource)" :current="$page === 'time-off'" wire:navigate>{{ __('Time off') }}</flux:navbar.item>
</flux:navbar>
