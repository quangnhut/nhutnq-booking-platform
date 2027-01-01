<?php

use App\Actions\Schedules\SetWeeklyHours;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->resource = Resource::factory()->at($this->location)->create(['name' => 'Dr. A']);
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);

    $this->page = fn () => Livewire::actingAs($this->manager)
        ->test('pages::app.resources.hours', ['resource' => $this->resource]);
    $this->hours = fn () => $this->resource->schedules()->orderBy('weekday')->orderBy('start_time')->get()
        ->map(fn (Schedule $row) => $row->weekday.' '.substr($row->start_time, 0, 5).'-'.substr($row->end_time, 0, 5))->all();
});

test('a manager opens the weekly hours and sees the location timezone', function () {
    $this->actingAs($this->manager)->get(route('app.resources.hours', $this->resource))
        ->assertOk()
        ->assertSee('Dr. A')
        ->assertSee('Asia/Ho_Chi_Minh');
});

test('a day can have several ranges', function () {
    ($this->page)()
        ->call('addRange', 1)
        ->set('days.1.0', ['start' => '13:30', 'end' => '17:30'])
        ->call('addRange', 1)
        ->set('days.1.1', ['start' => '08:00', 'end' => '12:00'])
        ->call('addRange', 7)
        ->set('days.7.0', ['start' => '18:00', 'end' => '00:00'])
        ->call('save')
        ->assertHasNoErrors();

    expect(($this->hours)())->toBe(['1 08:00-12:00', '1 13:30-17:30', '7 18:00-00:00'])
        ->and(AuditLog::where('action', 'schedule.updated')->sole()->subject_id)->toBe($this->resource->id)
        ->and($this->business->fresh()->version)->toBe(2);
});

test('copying Monday fills Tuesday to Friday and leaves the weekend', function () {
    ($this->page)()
        ->set('days.1', [['start' => '09:00', 'end' => '17:00']])
        ->set('days.3', [['start' => '10:00', 'end' => '11:00']])
        ->set('days.6', [['start' => '09:00', 'end' => '12:00']])
        ->call('copyMonday')
        ->call('save')
        ->assertHasNoErrors();

    expect(($this->hours)())->toBe([
        '1 09:00-17:00', '2 09:00-17:00', '3 09:00-17:00', '4 09:00-17:00', '5 09:00-17:00', '6 09:00-12:00',
    ]);
});

test('invalid hours are refused and nothing changes', function (array $ranges, string $field) {
    Schedule::factory()->create(['resource_id' => $this->resource->id, 'weekday' => 2]);

    ($this->page)()->set('days.1', $ranges)->call('save')->assertHasErrors($field);

    expect(($this->hours)())->toBe(['2 09:00-17:00'])
        ->and($this->business->fresh()->version)->toBe(1);
})->with([
    'overlapping' => [[['start' => '08:00', 'end' => '12:00'], ['start' => '11:00', 'end' => '15:00']], 'days.1.1.start'],
    'end before start' => [[['start' => '17:00', 'end' => '09:00']], 'days.1.0.end'],
    'missing start' => [[['start' => '', 'end' => '09:00']], 'days.1.0.start'],
    'not a time' => [[['start' => '9am', 'end' => '25:00']], 'days.1.0.end'],
]);

test('hours that touch are allowed', function () {
    ($this->page)()
        ->set('days.1', [['start' => '08:00', 'end' => '12:00'], ['start' => '12:00', 'end' => '17:00']])
        ->call('save')
        ->assertHasNoErrors();

    expect(($this->hours)())->toBe(['1 08:00-12:00', '1 12:00-17:00']);
});

test('an unknown weekday is refused', function () {
    ($this->page)()->set('days.8', [['start' => '08:00', 'end' => '12:00']])->call('save')->assertHasErrors('days');
});

test('existing hours are shown, and saving them unchanged changes nothing', function () {
    Schedule::factory()->create(['resource_id' => $this->resource->id, 'end_time' => '00:00']);

    ($this->page)()
        ->assertSet('days.1', [['start' => '09:00', 'end' => '00:00']])
        ->assertSet('days.2', [])
        ->call('save')
        ->assertHasNoErrors();

    expect(AuditLog::count())->toBe(0)->and($this->business->fresh()->version)->toBe(1);
});

test('removing every range makes it a day off', function () {
    Schedule::factory()->create(['resource_id' => $this->resource->id]);

    ($this->page)()->call('removeRange', 1, 0)->call('save')->assertHasNoErrors();

    expect(($this->hours)())->toBe([]);
});

test('hours with dates are left alone', function () {
    Schedule::factory()->create(['resource_id' => $this->resource->id, 'effective_from' => '2027-06-01']);

    app(SetWeeklyHours::class)->handle($this->manager, $this->resource, [2 => [['start' => '10:00', 'end' => '12:00']]]);

    expect(($this->hours)())->toBe(['1 09:00-17:00', '2 10:00-12:00']);
});

test('staff cannot open or change weekly hours', function () {
    $page = ($this->page)()->set('days.1', [['start' => '09:00', 'end' => '17:00']]);
    $staff = User::factory()->memberOf($this->business, 'staff')->create();

    $this->actingAs($staff)->get(route('app.resources.hours', $this->resource))->assertForbidden();
    $page->call('save')->assertForbidden();

    expect(($this->hours)())->toBe([]);
});

test('business B cannot open business A\'s weekly hours', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);

    $this->actingAs($this->manager)->withBusiness($b)
        ->get(route('app.resources.hours', $this->resource))->assertNotFound();
});

test('saving hours is refused after switching business', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);
    $page = ($this->page)()->set('days.1', [['start' => '09:00', 'end' => '17:00']]);

    $this->withBusiness($b);
    $page->call('save')->assertStatus(409);

    expect(Schedule::count())->toBe(0);
});
