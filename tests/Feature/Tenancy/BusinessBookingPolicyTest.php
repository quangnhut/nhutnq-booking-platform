<?php

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a new business uses the platform defaults from config', function () {
    config(['booking.hold_minutes' => 7]);

    $policy = Business::factory()->create()->fresh()->bookingPolicy();

    expect($policy->holdMinutes)->toBe(7)
        ->and($policy->reminderMinutes)->toBe(config('booking.reminder_minutes'));
});

test('a business reads its own stored settings', function () {
    $business = Business::factory()->create(['settings' => ['max_advance_days' => 14]]);

    expect($business->fresh()->bookingPolicy()->maxAdvanceDays)->toBe(14);
});
