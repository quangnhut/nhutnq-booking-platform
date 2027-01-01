<?php

use App\Actions\Services\CreateService;
use App\Actions\Services\UpdateService;
use App\Enums\Currency;
use App\Enums\DepositType;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create(['name' => 'A branch']);
    $this->doctorA = Resource::factory()->at($this->location)->create(['name' => 'Dr. A']);
    $this->doctorB = Resource::factory()->at($this->location)->create(['name' => 'Dr. B']);
    $this->room = Resource::factory()->at($this->location)->create(['name' => 'Laser room', 'type' => 'room']);
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);
});

/**
 * @param  list<string>  $resourceIds
 * @return array{label: string, quantity: int, resourceIds: list<string>}
 */
function requirement(array $resourceIds, int $quantity = 1, string $label = 'Doctor'): array
{
    return ['label' => $label, 'quantity' => $quantity, 'resourceIds' => $resourceIds];
}

/**
 * The service form with valid details and the given requirements.
 *
 * @param  list<array{label: string, quantity: int, resourceIds: list<string>}>  $requirements
 */
function serviceForm(User $user, array $requirements, ?Service $service = null): Testable
{
    return Livewire::actingAs($user)
        ->test('pages::app.services.form', $service ? ['service' => $service] : [])
        ->set('name', 'Laser treatment')
        ->set('price', '500000')
        ->set('requirements', $requirements);
}

test('a manager adds a service that needs a doctor and a room', function () {
    serviceForm($this->manager, [
        requirement([$this->doctorA->id, $this->doctorB->id]),
        requirement([$this->room->id], label: 'Room'),
    ])
        ->set('depositType', 'percent')
        ->set('depositValue', '20')
        ->set('minNoticeMinutes', '0')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('app.services.index'));

    $service = Service::sole();

    expect($service->business_id)->toBe($this->business->id)
        ->and($service->price)->toBe(500000)
        ->and($service->currency)->toBe(Currency::Vnd)
        ->and($service->deposit_type)->toBe(DepositType::Percent)
        ->and($service->deposit_value)->toBe(20)
        ->and($service->min_notice_minutes)->toBe(0)
        ->and($service->max_advance_days)->toBeNull()
        ->and($service->location()?->id)->toBe($this->location->id)
        ->and($service->requirements->map(fn (ServiceRequirement $r) => [$r->label, $r->quantity, $r->resources->pluck('name')->all()])->all())
        ->toBe([['Doctor', 1, ['Dr. A', 'Dr. B']], ['Room', 1, ['Laser room']]])
        ->and(AuditLog::where('action', 'service.created')->sole()->subject_id)->toBe($service->id);
});

test('a USD business stores prices and deposits in cents', function () {
    $this->business->update(['currency' => Currency::Usd]);

    serviceForm($this->manager, [requirement([$this->doctorA->id])])
        ->set('price', '49.99')
        ->set('depositType', 'fixed')
        ->set('depositValue', '10.5')
        ->call('save')
        ->assertHasNoErrors();

    $service = Service::sole();

    expect([$service->price, $service->deposit_value, $service->currency])->toBe([4999, 1050, Currency::Usd]);

    Livewire::test('pages::app.services.form', ['service' => $service])
        ->assertSet('price', '49.99')
        ->assertSet('depositValue', '10.50');
});

test('requirements without enough usable resources are refused', function (Closure $requirements, string $error) {
    serviceForm($this->manager, $requirements->call($this))->call('save')->assertHasErrors($error);

    expect(Service::count())->toBe(0);
})->with([
    'no requirements' => [fn () => [], 'requirements'],
    'no resources' => [fn () => [requirement([])], 'requirements.0.resourceIds'],
    'fewer than the quantity' => [fn () => [requirement([$this->doctorA->id], 2)], 'requirements.0.resourceIds'],
    'the same resource sent twice' => [fn () => [requirement([$this->doctorA->id, $this->doctorA->id], 2)], 'requirements.0.resourceIds'],
    'inactive resources do not count' => [
        fn () => [requirement([Resource::factory()->at($this->location)->inactive()->create()->id])],
        'requirements.0.resourceIds',
    ],
    'one resource in two requirements' => [
        fn () => [requirement([$this->doctorA->id, $this->doctorB->id]), requirement([$this->doctorA->id])],
        'requirements.1.resourceIds',
    ],
    'resources at two locations' => [
        fn () => [
            requirement([$this->doctorA->id]),
            requirement([Resource::factory()->at(Location::factory()->for($this->business)->create())->create()->id]),
        ],
        'requirements',
    ],
    'another business\'s resource' => [
        fn () => [requirement([$this->doctorA->id, Resource::factory()->create()->id])],
        'requirements.0.resourceIds',
    ],
]);

test('service input is validated', function (array $input, string $error) {
    $form = serviceForm($this->manager, [requirement([$this->doctorA->id])]);

    foreach ($input as $field => $value) {
        $form->set($field, $value);
    }

    $form->call('save')->assertHasErrors($error);

    expect(Service::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'empty duration' => [['durationMinutes' => ''], 'durationMinutes'],
    'negative buffer' => [['bufferAfter' => '-5'], 'bufferAfter'],
    'VND decimals' => [['price' => '1.5'], 'price'],
    'deposit above the price' => [['depositType' => 'fixed', 'depositValue' => '500001'], 'depositValue'],
    'deposit over 100 %' => [['depositType' => 'percent', 'depositValue' => '101'], 'depositValue'],
    'missing deposit' => [['depositType' => 'fixed'], 'depositValue'],
    'unknown deposit type' => [['depositType' => 'gift'], 'depositType'],
    'missing label' => [['requirements.0.label' => ''], 'requirements.0.label'],
    'zero quantity' => [['requirements.0.quantity' => 0], 'requirements.0.quantity'],
]);

test('a service can be switched off, but not back on, after its resources are switched off', function () {
    $service = Service::factory()->for($this->business)->requiring($this->doctorA)->create();
    $this->doctorA->update(['is_active' => false]);

    $save = fn (bool $active) => Livewire::actingAs($this->manager)
        ->test('pages::app.services.form', ['service' => $service->fresh()])
        ->set('isActive', $active)
        ->call('save');

    $save(false)->assertHasNoErrors();
    expect($service->fresh()->is_active)->toBeFalse();

    $save(true)->assertHasErrors('requirements.0.resourceIds');
    expect($service->fresh()->is_active)->toBeFalse();
});

test('a switched-off service still needs enough resources', function () {
    serviceForm($this->manager, [requirement([$this->doctorA->id], 2)])
        ->set('isActive', false)
        ->call('save')
        ->assertHasErrors('requirements.0.resourceIds');
});

test('the actions enforce the rules without the form', function (array $data, int $quantity, string $error) {
    $data = [
        'name' => 'Consultation', 'duration_minutes' => 60, 'buffer_before' => 0, 'buffer_after' => 0,
        'slot_interval_minutes' => 30, 'price' => 100, 'deposit_type' => DepositType::None, 'deposit_value' => 0,
        'min_notice_minutes' => null, 'max_advance_days' => null, 'requires_approval' => false, 'is_active' => true,
        ...$data,
    ];
    $requirements = [['label' => 'Doctor', 'quantity' => $quantity, 'resource_ids' => [$this->doctorA->id]]];
    $service = Service::factory()->for($this->business)->requiring($this->doctorA)->create(['name' => 'Before']);

    $actions = [
        fn () => app(CreateService::class)->handle($this->manager, $data, $requirements),
        fn () => app(UpdateService::class)->handle($this->manager, $service, $data, $requirements),
    ];

    foreach ($actions as $action) {
        try {
            $action();
            $this->fail('The action accepted invalid data.');
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey($error);
        }
    }

    expect(Service::pluck('name')->all())->toBe(['Before']);
})->with([
    'quantity 0' => [[], 0, 'requirements.0.quantity'],
    'fixed deposit above the price' => [['deposit_type' => DepositType::Fixed, 'deposit_value' => 101], 1, 'depositValue'],
    'fixed deposit of zero' => [['deposit_type' => DepositType::Fixed, 'deposit_value' => 0], 1, 'depositValue'],
    'percentage above 100' => [['deposit_type' => DepositType::Percent, 'deposit_value' => 101], 1, 'depositValue'],
]);

test('editing replaces the requirements and logs what changed', function () {
    $service = Service::factory()->for($this->business)->requiring($this->doctorA)->create(['name' => 'Laser treatment', 'price' => 500000]);

    serviceForm($this->manager, [requirement([$this->doctorB->id], label: 'Provider')], $service)
        ->set('durationMinutes', '45')
        ->call('save')
        ->assertHasNoErrors();

    expect($service->fresh()->duration_minutes)->toBe(45)
        ->and($service->fresh()->requirements->sole()->resources->sole()->id)->toBe($this->doctorB->id)
        ->and(AuditLog::where('action', 'service.updated')->sole()->meta)->toBe(['changed' => ['duration_minutes', 'requirements']]);
});

test('saving a service without changes logs nothing', function () {
    $service = Service::factory()->for($this->business)->requiring($this->doctorB, $this->doctorA)->create();

    Livewire::actingAs($this->manager)
        ->test('pages::app.services.form', ['service' => $service])
        ->call('save')
        ->assertHasNoErrors();

    expect(AuditLog::count())->toBe(0);
});

test('a refused edit changes nothing', function () {
    $service = Service::factory()->for($this->business)->requiring($this->doctorA)->create(['name' => 'Before']);

    serviceForm($this->manager, [requirement([$this->doctorB->id], 2)], $service)->call('save')->assertHasErrors();

    expect($service->fresh()->name)->toBe('Before')
        ->and($service->fresh()->requirements->sole()->resources->sole()->id)->toBe($this->doctorA->id)
        ->and(AuditLog::count())->toBe(0);
});

test('requirements can be added and removed, and a new location clears the resources', function () {
    $elsewhere = Location::factory()->for($this->business)->create(['name' => 'B branch']);

    serviceForm($this->manager, [requirement([$this->doctorA->id]), requirement([$this->room->id], label: 'Room')])
        ->assertSee('Laser room')
        ->call('removeRequirement', 0)
        ->assertSet('requirements', [requirement([$this->room->id], label: 'Room')])
        ->call('addRequirement')
        ->assertCount('requirements', 2)
        ->set('locationId', $elsewhere->id)
        ->assertSet('requirements.0.resourceIds', [])
        ->assertDontSee('Laser room');
});

test('a manager sees the services list', function () {
    Service::factory()->for($this->business)->requiring($this->doctorA)->create(['name' => 'Consultation', 'price' => 150000]);

    $this->actingAs($this->manager)
        ->get(route('app.services.index'))
        ->assertOk()
        ->assertSeeInOrder(['Consultation', $this->location->name, '150.000 ₫']);
});

test('staff cannot open service pages', function (string $route) {
    $service = Service::factory()->for($this->business)->create();

    $this->actingAs(User::factory()->memberOf($this->business, 'staff')->create())
        ->get(route($route, $service))
        ->assertForbidden();
})->with(['app.services.index', 'app.services.create', 'app.services.edit']);

test('business B cannot see or edit business A\'s service', function () {
    $service = Service::factory()->for($this->business)->create(['name' => 'Consultation']);
    $b = Business::factory()->create();
    // Also a member of A, so only the selected business keeps the data apart.
    $user = User::factory()->memberOf($b)->memberOf($this->business)->create();

    $this->actingAs($user)->withBusiness($b);

    $this->get(route('app.services.index'))->assertOk()->assertDontSee('Consultation');
    $this->get(route('app.services.edit', $service))->assertNotFound();
});

test('saving a service is refused after switching business', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);
    $form = serviceForm($this->manager, [requirement([$this->doctorA->id])]);

    $this->withBusiness($b);
    $form->call('save')->assertStatus(409);

    expect(Service::withoutGlobalScopes()->count())->toBe(0);
});
