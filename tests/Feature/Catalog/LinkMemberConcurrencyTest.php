<?php

use App\Actions\Members\RemoveMember;
use App\Actions\Resources\CreateResource;
use App\Actions\Resources\UpdateResource;
use App\Enums\ResourceType;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;

// Two connections must see the same rows, so data is committed and removed again afterwards.
uses(DatabaseTruncation::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->owner = User::factory()->memberOf($this->business)->create();
    $this->doctor = User::factory()->memberOf($this->business, 'staff')->create();
    $this->withBusiness($this->business);

    $data = [
        'location_id' => $this->location->id,
        'type' => ResourceType::Staff,
        'name' => 'Dr. A',
        'user_id' => $this->doctor->id,
        'is_active' => true,
    ];
    $unlinked = Resource::factory()->at($this->location)->create();

    $this->create = fn () => app(CreateResource::class)->handle($this->owner, $data);
    $this->update = fn () => app(UpdateResource::class)->handle($this->owner, $unlinked, $data);
    $this->remove = fn () => app(RemoveMember::class)->handle($this->owner, $this->business, $this->doctor);
});

afterEach(function () {
    $this->truncateDatabaseTables();
});

test('two people linking the same member: the second gets a form error', function (string $link) {
    expect(raceAgainst($this->create, $this->{$link}))->toBe('userId')
        ->and(Resource::where('user_id', $this->doctor->id)->count())->toBe(1);
})->with(['create', 'update']);

test('linking a member who is being removed is refused', function (string $link) {
    expect(raceAgainst($this->remove, $this->{$link}))->toBe('userId')
        ->and(Resource::whereNotNull('user_id')->count())->toBe(0);
})->with(['create', 'update']);

test('removing a member who is being linked clears the new link', function (string $link) {
    expect(raceAgainst($this->{$link}, $this->remove))->toBe('ok')
        ->and(Resource::whereNotNull('user_id')->count())->toBe(0)
        ->and($this->doctor->roleIn($this->business))->toBeNull();
})->with(['create', 'update']);
