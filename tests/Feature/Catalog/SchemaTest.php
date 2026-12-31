<?php

use App\Models\Business;
use App\Models\PricingRule;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('catalog tables have an indexed business_id', function (string $table) {
    $indexed = collect(DB::select('select indexdef from pg_indexes where tablename = ?', [$table]))
        ->contains(fn (object $index) => preg_match('/\(business_id[,)]/', $index->indexdef) === 1);

    expect($indexed)->toBeTrue();
})->with(['resources', 'services', 'pricing_rules']);

test('catalog queries only return the current business\'s rows', function (string $model) {
    [$a, $b] = Business::factory()->count(2)->create();
    $mine = $model::factory()->for($a)->create();
    $theirs = $model::factory()->for($b)->create();
    $this->withBusiness($a);

    expect($model::pluck('id')->all())->toBe([$mine->id])
        ->and($model::find($theirs->id))->toBeNull();
})->with([Resource::class, Service::class, PricingRule::class]);

test('a user can be linked to one resource per business', function () {
    $user = User::factory()->create();
    $business = Business::factory()->create();
    Resource::factory()->create(['user_id' => $user->id]);
    Resource::factory()->for($business)->create(['user_id' => $user->id]);

    expect(fn () => Resource::factory()->for($business)->create(['user_id' => $user->id]))
        ->toThrow(QueryException::class, '23505');
});

test('a pricing rule needs a service or a resource', function () {
    expect(fn () => PricingRule::factory()->create(['service_id' => null]))
        ->toThrow(QueryException::class, '23514');
});

test('deleting a business removes its catalog', function () {
    $resource = Resource::factory()->create();
    $service = Service::factory()->for($resource->business)->requiring($resource)->create();
    PricingRule::factory()->for($resource->business)->create(['service_id' => $service->id]);

    $resource->business->delete();

    foreach (['resources', 'services', 'service_requirements', 'requirement_resource', 'pricing_rules'] as $table) {
        expect(DB::table($table)->count())->toBe(0, $table);
    }
});
