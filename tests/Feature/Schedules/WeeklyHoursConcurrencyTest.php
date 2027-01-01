<?php

use App\Actions\Schedules\SetWeeklyHours;
use App\Models\Business;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;

// Two connections must see the same rows, so data is committed and removed again afterwards.
uses(DatabaseTruncation::class);

afterEach(function () {
    $this->truncateDatabaseTables();
});

test('two people saving weekly hours at once leave one set of hours', function () {
    $business = Business::factory()->create();
    $resource = Resource::factory()->for($business)->create();
    $owner = User::factory()->memberOf($business)->create();
    $this->withBusiness($business);

    $save = fn (string $start, string $end) => fn () => app(SetWeeklyHours::class)
        ->handle($owner, $resource, [1 => [['start' => $start, 'end' => $end]]]);

    expect(raceAgainst($save('08:00', '12:00'), $save('10:00', '15:00')))->toBe('ok')
        ->and($resource->schedules()->sole()->start_time)->toBe('10:00:00')
        ->and($business->fresh()->version)->toBe(3);
});
