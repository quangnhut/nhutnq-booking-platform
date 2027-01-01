<?php

use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\TimeOff;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('the database refuses invalid weekly hours', function (array $attributes) {
    expect(fn () => Schedule::factory()->create($attributes))->toThrow(QueryException::class, '23514');
})->with([
    'weekday 0' => [['weekday' => 0]],
    'weekday 8' => [['weekday' => 8]],
    'end before start' => [['start_time' => '17:00', 'end_time' => '09:00']],
    'empty range' => [['start_time' => '09:00', 'end_time' => '09:00']],
    'dates out of order' => [['effective_from' => '2027-06-02', 'effective_until' => '2027-06-01']],
]);

test('weekly hours can end at midnight', function () {
    expect(Schedule::factory()->create(['end_time' => '00:00'])->exists)->toBeTrue();
});

test('the database refuses a holiday with times or without a location', function (array $attributes) {
    expect(fn () => ScheduleException::factory()->create($attributes))->toThrow(QueryException::class, '23514');
})->with([
    'no location' => [['location_id' => null]],
    'with times' => [['start_time' => '09:00', 'end_time' => '12:00']],
]);

test('the database refuses an invalid extra opening', function (array $attributes) {
    $resource = Resource::factory()->create();

    expect(fn () => ScheduleException::factory()->opening($resource)->create($attributes))
        ->toThrow(QueryException::class, '23514');
})->with([
    'no resource' => [['resource_id' => null]],
    'no times' => [['start_time' => null, 'end_time' => null]],
    'end before start' => [['start_time' => '20:00', 'end_time' => '18:00']],
]);

test('a location has one holiday per date', function () {
    $location = Location::factory()->create();
    ScheduleException::factory()->closing($location)->create();

    expect(fn () => ScheduleException::factory()->closing($location)->create())
        ->toThrow(QueryException::class, '23505');
});

test('the database refuses time off that ends before it starts', function () {
    expect(fn () => TimeOff::factory()->create(['ends_at' => '2027-05-10 02:00:00']))
        ->toThrow(QueryException::class, '23514');
});

test('exceptions are scoped to the current business', function () {
    [$a, $b] = Business::factory()->count(2)->create();
    $mine = ScheduleException::factory()->for($a)->create();
    $theirs = ScheduleException::factory()->for($b)->create();
    $this->withBusiness($a);

    expect(ScheduleException::pluck('id')->all())->toBe([$mine->id])
        ->and(ScheduleException::find($theirs->id))->toBeNull();
});

test('deleting a business removes its schedules', function () {
    $resource = Resource::factory()->create();
    Schedule::factory()->create(['resource_id' => $resource->id]);
    TimeOff::factory()->create(['resource_id' => $resource->id]);
    ScheduleException::factory()->opening($resource)->create();

    $resource->business->delete();

    foreach (['schedules', 'schedule_exceptions', 'time_off'] as $table) {
        expect(DB::table($table)->count())->toBe(0, $table);
    }
});
