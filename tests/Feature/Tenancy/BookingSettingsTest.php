<?php

use App\Enums\MemberRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create(['settings' => ['hold_minutes' => 15, 'unrelated' => 'kept']]);
    $this->withBusiness($this->business);
});

test('owners and managers can open booking rules; staff cannot', function (MemberRole $role, int $status) {
    $this->actingAs(User::factory()->memberOf($this->business, $role)->create())
        ->get(route('app.settings.booking'))
        ->assertStatus($status);
})->with([
    'owner' => [MemberRole::Owner, 200],
    'manager' => [MemberRole::Manager, 200],
    'staff' => [MemberRole::Staff, 403],
]);

test('the form shows stored values and defaults for missing ones', function () {
    Livewire::actingAs(User::factory()->memberOf($this->business, MemberRole::Owner)->create())
        ->test('pages::app.settings.booking')
        ->assertSet('holdMinutes', 15)
        ->assertSet('maxAdvanceDays', config('booking.max_advance_days'))
        ->assertSet('reminderMinutes', '1440, 120');
});

test('a manager saves booking rules', function () {
    $manager = User::factory()->memberOf($this->business, MemberRole::Manager)->create();

    Livewire::actingAs($manager)
        ->test('pages::app.settings.booking')
        ->set('maxAdvanceDays', 30)
        ->set('reminderMinutes', '60, 1440, 60')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('reminderMinutes', '1440, 60');

    $business = $this->business->fresh();
    $policy = $business->bookingPolicy();

    expect($policy->maxAdvanceDays)->toBe(30)
        ->and($policy->holdMinutes)->toBe(15)
        ->and($policy->reminderMinutes)->toBe([1440, 60])
        ->and($business->settings['unrelated'])->toBe('kept')
        ->and(AuditLog::where('action', 'settings.updated')->sole()->meta)
        ->toEqual(['changed' => ['max_advance_days', 'reminder_minutes']]);
});

test('an empty reminder list turns reminders off', function (string $text) {
    Livewire::actingAs(User::factory()->memberOf($this->business, MemberRole::Owner)->create())
        ->test('pages::app.settings.booking')
        ->set('reminderMinutes', $text)
        ->call('save')
        ->assertHasNoErrors();

    expect($this->business->fresh()->bookingPolicy()->reminderMinutes)->toBe([]);
})->with(['empty' => '', 'only spaces' => '   ']);

test('saving without changes writes no audit row', function () {
    Livewire::actingAs(User::factory()->memberOf($this->business, MemberRole::Owner)->create())
        ->test('pages::app.settings.booking')
        ->call('save')
        ->assertHasNoErrors();

    expect(AuditLog::count())->toBe(0);
});

test('booking rules are validated', function (string $field, mixed $value) {
    Livewire::actingAs(User::factory()->memberOf($this->business, MemberRole::Owner)->create())
        ->test('pages::app.settings.booking')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    expect($this->business->fresh()->settings)->toEqual(['hold_minutes' => 15, 'unrelated' => 'kept']);
})->with([
    'zero hold' => ['holdMinutes', 0],
    'hold too long' => ['holdMinutes', 61],
    'negative notice' => ['minNoticeMinutes', -1],
    'zero advance days' => ['maxAdvanceDays', 0],
    'reminders with text' => ['reminderMinutes', '60, soon'],
    'reminder of zero' => ['reminderMinutes', '0'],
    'too many reminders' => ['reminderMinutes', '1, 2, 3, 4, 5, 6'],
]);

test('business B sees and saves only its own booking rules', function () {
    $other = Business::factory()->create();
    $this->withBusiness($other);

    Livewire::actingAs(User::factory()->memberOf($other, MemberRole::Owner)->create())
        ->test('pages::app.settings.booking')
        ->assertSet('holdMinutes', config('booking.hold_minutes'))
        ->set('holdMinutes', 30)
        ->call('save');

    expect($other->fresh()->bookingPolicy()->holdMinutes)->toBe(30)
        ->and($this->business->fresh()->bookingPolicy()->holdMinutes)->toBe(15);
});

test('business B\'s owner cannot open booking rules while A is the current business', function () {
    $outsider = User::factory()->memberOf(Business::factory()->create(), MemberRole::Owner)->create();

    Livewire::actingAs($outsider)
        ->test('pages::app.settings.booking')
        ->assertForbidden();
});
