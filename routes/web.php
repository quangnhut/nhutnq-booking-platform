<?php

use App\Http\Controllers\SwitchBusinessController;
use App\Http\Middleware\ResolvePublicBusiness;
use App\Support\CurrentBusiness;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('onboarding', 'pages::onboarding')->name('onboarding');
    Route::post('businesses/{business}/switch', SwitchBusinessController::class)->name('businesses.switch');
});

Route::middleware(['auth', 'verified', 'business'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'business'])->prefix('app')->name('app.')->group(function () {
    Route::livewire('locations', 'pages::app.locations.index')->name('locations.index');
    Route::livewire('locations/create', 'pages::app.locations.form')->name('locations.create');
    Route::livewire('locations/{location}/edit', 'pages::app.locations.form')->name('locations.edit');
    Route::livewire('locations/{location}/holidays', 'pages::app.locations.holidays')->name('locations.holidays');
    Route::livewire('resources', 'pages::app.resources.index')->name('resources.index');
    Route::livewire('resources/create', 'pages::app.resources.form')->name('resources.create');
    Route::livewire('resources/{resource}/edit', 'pages::app.resources.form')->name('resources.edit');
    Route::livewire('resources/{resource}/hours', 'pages::app.resources.hours')->name('resources.hours');
    Route::livewire('resources/{resource}/openings', 'pages::app.resources.openings')->name('resources.openings');
    Route::livewire('resources/{resource}/time-off', 'pages::app.resources.time-off')->name('resources.time-off');
    Route::livewire('services', 'pages::app.services.index')->name('services.index');
    Route::livewire('services/create', 'pages::app.services.form')->name('services.create');
    Route::livewire('services/{service}/edit', 'pages::app.services.form')->name('services.edit');
    Route::livewire('pricing-rules', 'pages::app.pricing-rules.index')->name('pricing-rules.index');
    Route::livewire('pricing-rules/create', 'pages::app.pricing-rules.form')->name('pricing-rules.create');
    Route::livewire('pricing-rules/{pricingRule}/edit', 'pages::app.pricing-rules.form')->name('pricing-rules.edit');
    Route::livewire('members', 'pages::app.members')->name('members');
    Route::livewire('settings/booking', 'pages::app.settings.booking')->name('settings.booking');
});

// Placeholder public page; the booking flow arrives in Phase 6.
Route::middleware(ResolvePublicBusiness::class)
    ->get('b/{slug}', fn (CurrentBusiness $current) => view('public.business', ['business' => $current->get()]))
    ->name('public.business');

require __DIR__.'/settings.php';
