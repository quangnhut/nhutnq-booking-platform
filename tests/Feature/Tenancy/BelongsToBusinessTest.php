<?php

use App\Exceptions\MissingCurrentBusiness;
use App\Models\Business;
use App\Models\Location;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('queries only return rows of the current business', function () {
    [$a, $b] = Business::factory()->count(2)->create();
    $ours = Location::factory()->for($a)->create();
    $theirs = Location::factory()->for($b)->create();

    app(CurrentBusiness::class)->set($a);

    expect(Location::pluck('id')->all())->toBe([$ours->id])
        ->and(Location::find($theirs->id))->toBeNull();
});

test('creating a model fills in the current business', function () {
    $business = Business::factory()->create();
    app(CurrentBusiness::class)->set($business);

    $location = Location::create(['name' => 'Main', 'timezone' => 'Asia/Ho_Chi_Minh']);

    expect($location->business_id)->toBe($business->id);
});

test('querying without a current business throws', function () {
    Location::query()->get();
})->throws(MissingCurrentBusiness::class);

test('creating without a current business throws', function () {
    Location::create(['name' => 'Main', 'timezone' => 'Asia/Ho_Chi_Minh']);
})->throws(MissingCurrentBusiness::class);
