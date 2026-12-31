<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <x-business-switcher />

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    @if (app(App\Support\CurrentBusiness::class)->has())
                        @can('viewAny', App\Models\Location::class)
                            <flux:sidebar.item icon="map-pin" :href="route('app.locations.index')" :current="request()->routeIs('app.locations.*')" wire:navigate>
                                {{ __('Locations') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Resource::class)
                            <flux:sidebar.item icon="cube" :href="route('app.resources.index')" :current="request()->routeIs('app.resources.*')" wire:navigate>
                                {{ __('Resources') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\Service::class)
                            <flux:sidebar.item icon="briefcase" :href="route('app.services.index')" :current="request()->routeIs('app.services.*')" wire:navigate>
                                {{ __('Services') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('viewAny', App\Models\PricingRule::class)
                            <flux:sidebar.item icon="banknotes" :href="route('app.pricing-rules.index')" :current="request()->routeIs('app.pricing-rules.*')" wire:navigate>
                                {{ __('Pricing rules') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('manageSettings', app(App\Support\CurrentBusiness::class)->get())
                            <flux:sidebar.item icon="adjustments-horizontal" :href="route('app.settings.booking')" :current="request()->routeIs('app.settings.booking')" wire:navigate>
                                {{ __('Booking rules') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('manageMembers', app(App\Support\CurrentBusiness::class)->get())
                            <flux:sidebar.item icon="users" :href="route('app.members')" :current="request()->routeIs('app.members')" wire:navigate>
                                {{ __('Members') }}
                            </flux:sidebar.item>
                        @endcan
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
