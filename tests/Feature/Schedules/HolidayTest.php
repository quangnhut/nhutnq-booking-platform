<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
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
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);

    $this->page = fn () => Livewire::actingAs($this->manager)
        ->test('pages::app.locations.holidays', ['location' => $this->location]);
});

test('a manager adds a holiday of several days', function () {
    ($this->page)()
        ->set('from', '2027-02-27')->set('until', '2027-03-01')->set('name', 'Tết')
        ->call('add')
        ->assertHasNoErrors()
        ->assertSee('Tết')
        ->assertSet('from', '');

    expect($this->location->holidays()->orderBy('date')->pluck('name', 'date')->all())
        ->toBe(['2027-02-27' => 'Tết', '2027-02-28' => 'Tết', '2027-03-01' => 'Tết'])
        ->and(AuditLog::where('action', 'holidays.added')->sole()->subject_id)->toBe($this->location->id)
        ->and($this->business->fresh()->version)->toBe(2);
});

test('without a last day the holiday is one day', function () {
    ($this->page)()->set('from', '2027-04-30')->call('add')->assertHasNoErrors();

    expect($this->location->holidays()->pluck('date')->all())->toBe(['2027-04-30']);
});

test('invalid holidays are refused', function (string $from, string $until, string $field) {
    ScheduleException::factory()->closing($this->location)->create(['date' => '2027-09-02']);

    ($this->page)()->set('from', $from)->set('until', $until)->call('add')->assertHasErrors($field);

    expect(ScheduleException::count())->toBe(1)
        ->and($this->business->fresh()->version)->toBe(1);
})->with([
    'no date' => ['', '', 'from'],
    'not a date' => ['2027-02-30', '', 'from'],
    'past in the location timezone' => ['2027-02-01', '', 'from'],
    'last day before first day' => ['2027-03-02', '2027-03-01', 'until'],
    'too many days' => ['2027-03-01', '2037-03-01', 'until'],
    'one day is already a holiday' => ['2027-09-01', '2027-09-03', 'from'],
]);

test('today in the location timezone can be a holiday', function () {
    ($this->page)()->set('from', '2027-02-02')->call('add')->assertHasNoErrors();
});

test('two locations can close on the same date', function () {
    ScheduleException::factory()->closing(Location::factory()->for($this->business)->create())->create(['date' => '2027-04-30']);

    ($this->page)()->set('from', '2027-04-30')->call('add')->assertHasNoErrors();
});

test('a manager deletes a holiday', function () {
    $holiday = ScheduleException::factory()->closing($this->location)->create();

    ($this->page)()->assertSee('National Day')->call('delete', $holiday->id)->assertDontSee('National Day');

    expect(ScheduleException::count())->toBe(0)
        ->and(AuditLog::where('action', 'schedule_exception.deleted')->sole()->meta)->toBe(['type' => 'closed'])
        ->and($this->business->fresh()->version)->toBe(2);
});

test('another location\'s or business\'s holiday cannot be deleted', function (bool $sameBusiness) {
    $location = Location::factory()->for($sameBusiness ? $this->business : Business::factory())->create();
    $holiday = ScheduleException::factory()->closing($location)->create();

    ($this->page)()->call('delete', $holiday->id)->assertNotFound();

    expect(ScheduleException::withoutGlobalScopes()->count())->toBe(1);
})->with(['same business' => true, 'another business' => false]);

test('staff cannot open or change holidays', function () {
    $holiday = ScheduleException::factory()->closing($this->location)->create();
    $addPage = ($this->page)()->set('from', '2027-04-30');
    $deletePage = ($this->page)();
    $staff = User::factory()->memberOf($this->business, 'staff')->create();

    $this->actingAs($staff)->get(route('app.locations.holidays', $this->location))->assertForbidden();
    $addPage->call('add')->assertForbidden();
    $deletePage->call('delete', $holiday->id)->assertForbidden();

    expect($this->location->holidays()->pluck('id')->all())->toBe([$holiday->id]);
});

test('business B cannot open business A\'s holidays', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);

    $this->actingAs($this->manager)->withBusiness($b)
        ->get(route('app.locations.holidays', $this->location))->assertNotFound();
});

test('adding a holiday is refused after switching business', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);
    $page = ($this->page)()->set('from', '2027-04-30');

    $this->withBusiness($b);
    $page->call('add')->assertStatus(409);

    expect(ScheduleException::withoutGlobalScopes()->count())->toBe(0);
});
