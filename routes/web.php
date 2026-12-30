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

// Placeholder public page; the booking flow arrives in Phase 6.
Route::middleware(ResolvePublicBusiness::class)
    ->get('b/{slug}', fn (CurrentBusiness $current) => view('public.business', ['business' => $current->get()]))
    ->name('public.business');

require __DIR__.'/settings.php';
