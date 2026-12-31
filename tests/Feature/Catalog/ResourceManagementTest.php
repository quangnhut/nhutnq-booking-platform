<?php

use App\Actions\Members\RemoveMember;
use App\Enums\ResourceType;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);
});

test('a manager sees the resources list', function () {
    Resource::factory()->at($this->location)->create(['name' => 'Laser room']);

    $this->actingAs($this->manager)
        ->get(route('app.resources.index'))
        ->assertOk()
        ->assertSee('Laser room');
});

test('staff cannot open resource pages', function (string $route) {
    $resource = Resource::factory()->at($this->location)->create();

    $this->actingAs(User::factory()->memberOf($this->business, 'staff')->create())
        ->get(route($route, $resource))
        ->assertForbidden();
})->with(['app.resources.index', 'app.resources.create', 'app.resources.edit']);

test('a manager adds a staff resource linked to a member', function () {
    $doctor = User::factory()->memberOf($this->business, 'staff')->create();

    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form')
        ->assertSet('locationId', $this->location->id)
        ->set('name', 'Dr. A')
        ->set('userId', (string) $doctor->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('app.resources.index'));

    $resource = Resource::sole();

    expect($resource->business_id)->toBe($this->business->id)
        ->and($resource->location_id)->toBe($this->location->id)
        ->and($resource->type)->toBe(ResourceType::Staff)
        ->and($resource->user_id)->toBe($doctor->id)
        ->and(AuditLog::where('action', 'resource.created')->sole()->subject_id)->toBe($resource->id);
});

test('a manager deactivates a resource', function () {
    $resource = Resource::factory()->at($this->location)->create();

    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form', ['resource' => $resource])
        ->set('isActive', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($resource->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::where('action', 'resource.updated')->sole()->meta)->toBe(['changed' => ['is_active']]);
});

test('a resource that is no longer staff loses its member link', function () {
    $resource = Resource::factory()->at($this->location)->create(['user_id' => $this->manager->id]);

    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form', ['resource' => $resource])
        ->set('type', 'room')
        ->call('save')
        ->assertHasNoErrors();

    expect($resource->fresh()->user_id)->toBeNull();
});

test('resource input is validated', function (string $field, string $value) {
    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form')
        ->set('name', 'Room 1')
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    expect(Resource::count())->toBe(0);
})->with([
    'missing name' => ['name', ''],
    'unknown type' => ['type', 'spaceship'],
    'missing location' => ['locationId', ''],
]);

test('another business\'s location or user is refused', function () {
    $other = Business::factory()->create();

    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form')
        ->set('name', 'Dr. A')
        ->set('locationId', Location::factory()->for($other)->create()->id)
        ->set('userId', (string) User::factory()->memberOf($other)->create()->id)
        ->call('save')
        ->assertHasErrors(['locationId', 'userId']);
});

test('a member cannot be linked to two resources', function () {
    $linked = Resource::factory()->at($this->location)->create(['user_id' => $this->manager->id]);

    Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form')
        ->set('name', 'Dr. A again')
        ->set('userId', (string) $this->manager->id)
        ->call('save')
        ->assertHasErrors('userId');

    // Saving the linked resource itself still works.
    Livewire::test('pages::app.resources.form', ['resource' => $linked])->call('save')->assertHasNoErrors();
});

test('a resource used by a service cannot move to another location', function () {
    $resource = Resource::factory()->at($this->location)->create();
    $elsewhere = Location::factory()->for($this->business)->create();
    $service = Service::factory()->for($this->business)->requiring($resource)->create();

    $move = fn () => Livewire::actingAs($this->manager)
        ->test('pages::app.resources.form', ['resource' => $resource])
        ->set('locationId', $elsewhere->id)
        ->call('save');

    $move()->assertHasErrors('locationId');
    expect($resource->fresh()->location_id)->toBe($this->location->id);

    $service->requirements()->delete();
    $move()->assertHasNoErrors();
    expect($resource->fresh()->location_id)->toBe($elsewhere->id);
});

test('removing a member unlinks their resource in this business only', function () {
    $other = Business::factory()->create();
    $doctor = User::factory()->memberOf($this->business, 'staff')->memberOf($other, 'staff')->create();
    $here = Resource::factory()->at($this->location)->create(['user_id' => $doctor->id]);
    $there = Resource::factory()->for($other)->create(['user_id' => $doctor->id]);

    app(RemoveMember::class)->handle($this->manager, $this->business, $doctor);

    expect($here->fresh()->user_id)->toBeNull()
        ->and(Resource::withoutGlobalScopes()->find($there->id)->user_id)->toBe($doctor->id);
});

test('business B cannot see or edit business A\'s resource', function () {
    $resource = Resource::factory()->at($this->location)->create(['name' => 'Laser room']);
    $b = Business::factory()->create();
    // Also a member of A, so only the selected business keeps the data apart.
    $user = User::factory()->memberOf($b)->memberOf($this->business)->create();

    $this->actingAs($user)->withBusiness($b);

    $this->get(route('app.resources.index'))->assertOk()->assertDontSee('Laser room');
    $this->get(route('app.resources.edit', $resource))->assertNotFound();
});

test('saving a resource is refused after switching business', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);
    $page = Livewire::actingAs($this->manager)->test('pages::app.resources.form')->set('name', 'Room 1');

    $this->withBusiness($b);
    $page->call('save')->assertStatus(409);

    expect(Resource::withoutGlobalScopes()->count())->toBe(0);
});
