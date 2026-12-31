<?php

use App\Enums\MemberRole;
use App\Http\Middleware\SetCurrentBusiness;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/*
 * A page opened for business A must not act on business B after the user
 * switches to B in another tab, even though they may manage both.
 */
beforeEach(function () {
    Notification::fake();
    [$this->a, $this->b] = Business::factory()->count(2)->create();
    $this->owner = User::factory()->memberOf($this->a)->memberOf($this->b)->create();
    $this->withBusiness($this->a);
});

test('member actions are refused after switching business', function (string $method, array $args) {
    $shared = User::factory()->memberOf($this->a, 'staff')->memberOf($this->b, 'staff')->create();
    $page = Livewire::actingAs($this->owner)->test('pages::app.members');

    $this->withBusiness($this->b);
    $page->call($method, $shared->id, ...$args)->assertStatus(409);

    expect($shared->roleIn($this->a))->toBe(MemberRole::Staff)
        ->and($shared->roleIn($this->b))->toBe(MemberRole::Staff);
})->with([
    'change role' => ['changeRole', ['manager']],
    'remove' => ['remove', []],
]);

test('adding a member is refused after switching business', function () {
    $invitee = User::factory()->create();
    $page = Livewire::actingAs($this->owner)->test('pages::app.members')->set('email', $invitee->email);

    $this->withBusiness($this->b);
    $page->call('invite')->assertStatus(409);

    expect($invitee->businesses()->count())->toBe(0);
});

test('saving a location is refused after switching business', function (bool $editing) {
    $location = Location::factory()->for($this->a)->create(['name' => 'Before']);
    $page = Livewire::actingAs($this->owner)
        ->test('pages::app.locations.form', $editing ? ['location' => $location] : [])
        ->set('name', 'After');

    $this->withBusiness($this->b);
    $page->call('save')->assertStatus(409);

    expect(DB::table('locations')->pluck('name')->all())->toBe(['Before'])
        ->and(AuditLog::count())->toBe(0);
})->with(['create' => false, 'edit' => true]);

/**
 * Save booking rules through Livewire's real update endpoint, so the session middleware runs.
 */
function saveBookingRulesOverHttp(string $html, int $holdMinutes): TestResponse
{
    $snapshot = collect(str($html)->matchAll('/wire:snapshot="([^"]+)"/'))
        ->map(fn (string $json) => html_entity_decode($json, ENT_QUOTES))
        ->sole(fn (string $json) => json_decode($json, true)['memo']['name'] === 'pages::app.settings.booking');

    // Each real request is a new PHP process; without this, Livewire skips the middleware on the second one.
    Livewire::flushState();

    return test()->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => ['holdMinutes' => $holdMinutes],
            'calls' => [['method' => 'save', 'params' => [], 'path' => '']],
        ]],
    ]);
}

test('over HTTP, a save reaches the selected business and a stale one is refused', function () {
    $html = $this->actingAs($this->owner)->get(route('app.settings.booking'))->assertOk()->getContent();

    saveBookingRulesOverHttp($html, 25)->assertOk();
    expect($this->a->fresh()->bookingPolicy()->holdMinutes)->toBe(25);

    $this->withSession([SetCurrentBusiness::SESSION_KEY => $this->b->id]);
    saveBookingRulesOverHttp($html, 45)->assertStatus(409);

    expect($this->a->fresh()->bookingPolicy()->holdMinutes)->toBe(25)
        ->and($this->b->fresh()->settings)->toBe([]);
});
