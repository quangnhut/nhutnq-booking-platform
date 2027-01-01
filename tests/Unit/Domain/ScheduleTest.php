<?php

use App\Domain\Schedules\LocalTime;
use App\Domain\Schedules\TimeRange;
use App\Domain\Schedules\WeeklyRange;
use Carbon\CarbonImmutable;

test('ranges overlap only when they share time', function (array $a, array $b, bool $overlap) {
    [$a, $b] = [new TimeRange(...$a), new TimeRange(...$b)];

    expect($a->overlaps($b))->toBe($overlap)
        ->and($b->overlaps($a))->toBe($overlap)
        ->and($a->overlapsAny([new TimeRange('00:00', '00:01'), $b]))->toBe($overlap);
})->with([
    'morning and afternoon' => [['08:00', '12:00'], ['13:30', '17:30'], false],
    'touching' => [['08:00', '12:00'], ['12:00', '17:00'], false],
    'partly' => [['08:00', '12:00'], ['11:59', '17:00'], true],
    'inside' => [['08:00', '17:00'], ['10:00', '11:00'], true],
    'the same' => [['08:00', '12:00'], ['08:00:00', '12:00:00'], true],
    'until midnight' => [['20:00', '00:00'], ['23:00', '23:30'], true],
]);

test('a range must end after it starts, and can end at midnight', function (string $start, string $end, bool $valid) {
    expect((new TimeRange($start, $end))->endsAfterStart())->toBe($valid);
})->with([
    ['09:00', '17:00', true],
    ['18:00', '00:00', true],
    ['00:00', '00:00', true],
    ['09:00', '09:00', false],
    ['22:00', '02:00', false],
]);

test('weekly hours apply on their weekday, from the first to the last effective date', function (
    string $date, ?string $from, ?string $until, bool $applies,
) {
    // 2027-06-07, 14 and 21 are Mondays.
    $range = new WeeklyRange(1, new TimeRange('09:00', '17:00'), $from, $until);

    expect($range->appliesOn(CarbonImmutable::parse($date, 'Asia/Ho_Chi_Minh')))->toBe($applies);
})->with([
    'no dates' => ['2027-06-14', null, null, true],
    'another weekday' => ['2027-06-15', null, null, false],
    'on the first date' => ['2027-06-14', '2027-06-14', null, true],
    'before the first date' => ['2027-06-07', '2027-06-14', null, false],
    'on the last date' => ['2027-06-14', null, '2027-06-14', true],
    'after the last date' => ['2027-06-21', null, '2027-06-14', false],
]);

test('a local time becomes the UTC instant for that date', function (string $date, string $time, string $timezone, string $utc) {
    expect(LocalTime::earliest($date, $time, $timezone)?->format('Y-m-d H:i e'))->toBe("{$utc} UTC")
        ->and(LocalTime::latest($date, $time, $timezone)?->format('Y-m-d H:i e'))->toBe("{$utc} UTC");
})->with([
    'Vietnam' => ['2027-05-10', '09:00', 'Asia/Ho_Chi_Minh', '2027-05-10 02:00'],
    'previous UTC date' => ['2027-05-10', '00:00', 'Asia/Ho_Chi_Minh', '2027-05-09 17:00'],
    'New York winter' => ['2027-01-11', '09:00', 'America/New_York', '2027-01-11 14:00'],
    'New York summer' => ['2027-07-12', '09:00', 'America/New_York', '2027-07-12 13:00'],
    'before clocks go forward' => ['2027-03-14', '01:30', 'America/New_York', '2027-03-14 06:30'],
    'after clocks go forward' => ['2027-03-14', '03:00', 'America/New_York', '2027-03-14 07:00'],
    'before clocks go back' => ['2027-11-07', '00:30', 'America/New_York', '2027-11-07 04:30'],
    'after clocks go back' => ['2027-11-07', '02:00', 'America/New_York', '2027-11-07 07:00'],
]);

test('a local time skipped by a clock change does not exist', function () {
    expect(LocalTime::earliest('2027-03-14', '02:30', 'America/New_York'))->toBeNull()
        ->and(LocalTime::latest('2027-03-14', '02:30', 'America/New_York'))->toBeNull();
});

test('a local time that happens twice has an earliest and a latest instant', function (
    string $date, string $time, string $timezone, string $earliest, string $latest,
) {
    expect(LocalTime::earliest($date, $time, $timezone)?->format('Y-m-d H:i'))->toBe($earliest)
        ->and(LocalTime::latest($date, $time, $timezone)?->format('Y-m-d H:i'))->toBe($latest);
})->with([
    'New York' => ['2027-11-07', '01:30', 'America/New_York', '2027-11-07 05:30', '2027-11-07 06:30'],
    'half an hour back' => ['2027-04-04', '01:45', 'Australia/Lord_Howe', '2027-04-03 14:45', '2027-04-03 15:15'],
]);
