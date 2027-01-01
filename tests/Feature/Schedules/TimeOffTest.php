<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\TimeOff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-02-01 18:00', 'UTC'));
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->resource = Resource::factory()->at($this->location)->create();
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);

    $this->page = fn () => Livewire::actingAs($this->manager)
        ->test('pages::app.resources.time-off', ['resource' => $this->resource]);
    $this->add = function (string $start, string $end, string $reason = '') {
        [$startDate, $startTime] = explode(' ', $start);
        [$endDate, $endTime] = explode(' ', $end);

        return ($this->page)()->set(compact('startDate', 'startTime', 'endDate', 'endTime', 'reason'))->call('add');
    };
    // Read as PostgreSQL stores it, without Eloquent.
    $this->stored = fn () => (array) DB::selectOne(
        "select to_char(starts_at at time zone 'UTC', 'YYYY-MM-DD HH24:MI') as start,
                to_char(ends_at at time zone 'UTC', 'YYYY-MM-DD HH24:MI') as end from time_off",
    );
});

test('time off entered in Ho Chi Minh City is stored in UTC and shown in local time', function () {
    ($this->add)('2027-05-10 09:00', '2027-05-11 00:00')
        ->assertHasNoErrors()
        ->assertSee('10 May 2027 09:00')
        ->assertSee('11 May 2027 00:00');

    expect(($this->stored)())->toBe(['start' => '2027-05-10 02:00', 'end' => '2027-05-10 17:00'])
        ->and($this->business->fresh()->version)->toBe(2);
});

test('the location timezone is used, not the business timezone', function () {
    $this->location->update(['timezone' => 'America/New_York']);

    ($this->add)('2027-07-12 09:00', '2027-07-12 17:00')->assertHasNoErrors();

    expect(($this->stored)())->toBe(['start' => '2027-07-12 13:00', 'end' => '2027-07-12 21:00']);
});

test('clock changes are respected', function (string $start, string $end, array $stored) {
    $this->location->update(['timezone' => 'America/New_York']);

    ($this->add)($start, $end)->assertHasNoErrors();

    expect(($this->stored)())->toBe($stored);
})->with([
    'forward: 23 hours' => ['2027-03-14 00:00', '2027-03-15 00:00', ['start' => '2027-03-14 05:00', 'end' => '2027-03-15 04:00']],
    'back: 25 hours' => ['2027-11-07 00:00', '2027-11-08 00:00', ['start' => '2027-11-07 04:00', 'end' => '2027-11-08 05:00']],
    'back: the repeated hour is covered twice' => ['2027-11-07 01:00', '2027-11-07 01:30', ['start' => '2027-11-07 05:00', 'end' => '2027-11-07 06:30']],
]);

test('a time skipped by a clock change is refused', function () {
    $this->location->update(['timezone' => 'America/New_York']);

    ($this->add)('2027-03-14 02:30', '2027-03-14 09:00')->assertHasErrors('startTime');
    ($this->add)('2027-03-13 09:00', '2027-03-14 02:30')->assertHasErrors('endTime');

    expect(TimeOff::count())->toBe(0);
});

test('invalid time off is refused', function (array $input, string $field) {
    ($this->page)()->set([
        'startDate' => '2027-05-10', 'startTime' => '09:00', 'endDate' => '2027-05-10', 'endTime' => '17:00', ...$input,
    ])->call('add')->assertHasErrors($field);

    expect(TimeOff::count())->toBe(0)->and($this->business->fresh()->version)->toBe(1);
})->with([
    'no start' => [['startDate' => ''], 'startDate'],
    'not a date' => [['endDate' => '2027-02-30'], 'endDate'],
    'end before start' => [['endTime' => '08:00'], 'endTime'],
    'already over' => [['startDate' => '2027-01-10', 'endDate' => '2027-01-10'], 'endTime'],
    'long reason' => [['reason' => str_repeat('a', 256)], 'reason'],
]);

test('the reason is encrypted and stays out of the audit log', function () {
    ($this->add)('2027-05-10 09:00', '2027-05-10 17:00', 'Knee surgery')->assertHasNoErrors()->assertSee('Knee surgery');

    $log = AuditLog::where('action', 'time_off.added')->sole();

    expect(TimeOff::sole()->reason)->toBe('Knee surgery')
        ->and(DB::table('time_off')->value('reason'))->not->toContain('Knee')
        ->and($log->subject_id)->toBe((string) TimeOff::sole()->id)
        ->and($log->meta)->toBeNull();
});

test('a manager deletes time off', function () {
    $timeOff = TimeOff::factory()->create(['resource_id' => $this->resource->id]);

    ($this->page)()->call('delete', $timeOff->id)->assertHasNoErrors();

    expect(TimeOff::count())->toBe(0)
        ->and(AuditLog::where('action', 'time_off.deleted')->count())->toBe(1)
        ->and($this->business->fresh()->version)->toBe(2);
});

test('another resource\'s or business\'s time off cannot be deleted', function (bool $sameBusiness) {
    $resource = Resource::factory()->for($sameBusiness ? $this->business : Business::factory())->create();
    $timeOff = TimeOff::factory()->create(['resource_id' => $resource->id]);

    ($this->page)()->call('delete', $timeOff->id)->assertNotFound();

    expect(TimeOff::count())->toBe(1);
})->with(['same business' => true, 'another business' => false]);

test('staff cannot open or change time off', function () {
    $page = ($this->page)();
    $staff = User::factory()->memberOf($this->business, 'staff')->create();

    $this->actingAs($staff)->get(route('app.resources.time-off', $this->resource))->assertForbidden();
    $page->call('add')->assertForbidden();
});

test('business B cannot open business A\'s time off', function () {
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);

    $this->actingAs($this->manager)->withBusiness($b)
        ->get(route('app.resources.time-off', $this->resource))->assertNotFound();
});
