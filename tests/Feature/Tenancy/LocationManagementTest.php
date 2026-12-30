<?php

use App\Enums\MemberRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
    $this->location = Location::factory()->for($this->business)->create(['name' => 'District 1']);
});

function memberWithRole(Business $business, MemberRole $role): User
{
    return User::factory()->memberOf($business, $role)->create();
}

test('owners and managers see the locations list', function (MemberRole $role) {
    $this->actingAs(memberWithRole($this->business, $role))
        ->withBusiness($this->business)
        ->get(route('app.locations.index'))
        ->assertOk()
        ->assertSee('District 1');
})->with([MemberRole::Owner, MemberRole::Manager]);

test('staff cannot open location pages', function (string $route) {
    $this->actingAs(memberWithRole($this->business, MemberRole::Staff))
        ->withBusiness($this->business)
        ->get(route($route, $this->location))
        ->assertForbidden();
})->with(['app.locations.index', 'app.locations.create', 'app.locations.edit']);

test('a manager can add a location', function () {
    $manager = memberWithRole($this->business, MemberRole::Manager);
    $this->withBusiness($this->business);

    Livewire::actingAs($manager)
        ->test('pages::app.locations.form')
        ->assertSet('timezone', 'Asia/Ho_Chi_Minh')
        ->set('name', 'Thu Duc')
        ->set('timezone', 'Asia/Bangkok')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('app.locations.index'));

    $location = Location::where('name', 'Thu Duc')->sole();

    expect($location->business_id)->toBe($this->business->id)
        ->and($location->timezone)->toBe('Asia/Bangkok')
        ->and(AuditLog::where('action', 'location.created')->sole()->subject_id)->toBe($location->id);
});

test('an owner can edit a location and the audit log lists changed fields only', function () {
    $owner = memberWithRole($this->business, MemberRole::Owner);
    $this->withBusiness($this->business);

    Livewire::actingAs($owner)
        ->test('pages::app.locations.form', ['location' => $this->location])
        ->assertSet('name', 'District 1')
        ->set('name', 'District 3')
        ->set('phone', '+84281234567')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->location->fresh()->name)->toBe('District 3')
        ->and(AuditLog::where('action', 'location.updated')->sole()->meta)->toBe(['changed' => ['name', 'phone']]);
});

test('location input is validated', function (string $field, mixed $value) {
    $this->withBusiness($this->business);

    Livewire::actingAs(memberWithRole($this->business, MemberRole::Owner))
        ->test('pages::app.locations.form')
        ->set('name', 'Branch')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);
})->with([
    'missing name' => ['name', ''],
    'offset timezone' => ['timezone', '+07:00'],
    'unknown timezone' => ['timezone', 'Mars/Olympus'],
]);

test('staff cannot mount the location form component', function () {
    $this->withBusiness($this->business);

    Livewire::actingAs(memberWithRole($this->business, MemberRole::Staff))
        ->test('pages::app.locations.form', ['location' => $this->location])
        ->assertForbidden();
});

test('business B cannot see business A\'s locations in the list', function () {
    $other = Business::factory()->create();

    $this->actingAs(memberWithRole($other, MemberRole::Owner))
        ->withBusiness($other)
        ->get(route('app.locations.index'))
        ->assertOk()
        ->assertDontSee('District 1');
});

test('business B cannot open or edit business A\'s location', function () {
    $other = Business::factory()->create();

    $this->actingAs(memberWithRole($other, MemberRole::Owner))
        ->withBusiness($other)
        ->get(route('app.locations.edit', $this->location))
        ->assertNotFound();
});

test('a member of both businesses cannot edit A\'s location while working in B', function () {
    $other = Business::factory()->create();
    $user = memberWithRole($this->business, MemberRole::Owner);
    $user->businesses()->attach($other, ['role' => 'owner']);

    $this->actingAs($user)
        ->withBusiness($other)
        ->get(route('app.locations.edit', $this->location))
        ->assertNotFound();
});
