<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\ScheduleException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Already 2 February in Ho Chi Minh City.
    $this->travelTo(CarbonImmutable::parse('2027-02-01 18:00', 'UTC'));
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->resource = Resource::factory()->at($this->location)->create();
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);

    $this->page = fn () => Livewire::actingAs($this->manager)
        ->test('pages::app.resources.openings', ['resource' => $this->resource]);
    $this->add = fn (string $date, string $start, string $end) => ($this->page)()
        ->set('date', $date)->set('start', $start)->set('end', $end)->call('add');
});

test('a manager adds an extra opening', function () {
    ($this->add)('2027-02-07', '18:00', '00:00')->assertHasNoErrors()->assertSee('18:00–00:00');

    $opening = ScheduleException::sole();

    expect($opening->only('resource_id', 'location_id', 'date', 'start_time', 'end_time'))->toBe([
        'resource_id' => $this->resource->id,
        'location_id' => null,
        'date' => '2027-02-07',
        'start_time' => '18:00:00',
        'end_time' => '00:00:00',
    ])
        ->and($opening->business_id)->toBe($this->business->id)
        ->and(AuditLog::where('action', 'opening.added')->sole()->subject_id)->toBe((string) $opening->id)
        ->and($this->business->fresh()->version)->toBe(2);
});

test('invalid extra openings are refused', function (string $date, string $start, string $end, string $field) {
    ScheduleException::factory()->opening($this->resource)->create(['date' => '2027-02-07']);

    ($this->add)($date, $start, $end)->assertHasErrors($field);

    expect(ScheduleException::count())->toBe(1)
        ->and($this->business->fresh()->version)->toBe(1);
})->with([
    'past in the location timezone' => ['2027-02-01', '18:00', '20:00', 'date'],
    'no start' => ['2027-02-08', '', '20:00', 'start'],
    'end before start' => ['2027-02-08', '20:00', '18:00', 'end'],
    'overlapping 18:00-20:00' => ['2027-02-07', '19:00', '21:00', 'start'],
]);

test('openings that touch or are for another resource are allowed', function () {
    ScheduleException::factory()->opening($this->resource)->create(['date' => '2027-02-07']);
    ScheduleException::factory()->opening(Resource::factory()->at($this->location)->create())
        ->create(['date' => '2027-02-07', 'start_time' => '20:00', 'end_time' => '22:00']);

    ($this->add)('2027-02-07', '20:00', '22:00')->assertHasNoErrors();
});

test('a manager deletes an extra opening', function () {
    $opening = ScheduleException::factory()->opening($this->resource)->create();

    ($this->page)()->call('delete', $opening->id)->assertHasNoErrors();

    expect(ScheduleException::count())->toBe(0)
        ->and($this->business->fresh()->version)->toBe(2);
});

test('another resource\'s, a location\'s or another business\'s exception cannot be deleted here', function (Closure $exception) {
    $id = $exception->call($this)->id;

    ($this->page)()->call('delete', $id)->assertNotFound();

    expect(ScheduleException::withoutGlobalScopes()->count())->toBe(1);
})->with([
    'another resource' => function () {
        return ScheduleException::factory()->opening(Resource::factory()->at($this->location)->create())->create();
    },
    'the location' => function () {
        return ScheduleException::factory()->closing($this->location)->create();
    },
    'another business' => function () {
        return ScheduleException::factory()->opening(Resource::factory()->create())->create();
    },
]);

test('staff cannot open or change extra openings', function () {
    $page = ($this->page)()->set('date', '2027-02-07')->set('start', '18:00')->set('end', '20:00');
    $staff = User::factory()->memberOf($this->business, 'staff')->create();

    $this->actingAs($staff)->get(route('app.resources.openings', $this->resource))->assertForbidden();
    $page->call('add')->assertForbidden();

    expect(ScheduleException::count())->toBe(0);
});

test('business B cannot open business A\'s extra openings', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);

    $this->actingAs($this->manager)->withBusiness($b)
        ->get(route('app.resources.openings', $this->resource))->assertNotFound();
});
