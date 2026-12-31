<?php

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

test('each role gets exactly its business abilities', function (MemberRole $role, array $allowed) {
    $business = Business::factory()->create();
    $user = User::factory()->memberOf($business, $role)->create();

    foreach (['view', 'manageSettings', 'manageMembers'] as $ability) {
        expect(Gate::forUser($user)->allows($ability, $business))
            ->toBe(in_array($ability, $allowed, true), "{$role->value} {$ability}");
    }
})->with([
    'owner' => [MemberRole::Owner, ['view', 'manageSettings', 'manageMembers']],
    'manager' => [MemberRole::Manager, ['view', 'manageSettings']],
    'staff' => [MemberRole::Staff, ['view']],
]);

test('each role gets exactly its location abilities', function (MemberRole $role, bool $allowed) {
    $business = Business::factory()->create();
    $user = User::factory()->memberOf($business, $role)->create();
    $location = Location::factory()->for($business)->create();
    $this->withBusiness($business);

    expect(Gate::forUser($user)->allows('viewAny', Location::class))->toBe($allowed)
        ->and(Gate::forUser($user)->allows('create', Location::class))->toBe($allowed)
        ->and(Gate::forUser($user)->allows('update', $location))->toBe($allowed);
})->with([
    'owner' => [MemberRole::Owner, true],
    'manager' => [MemberRole::Manager, true],
    'staff' => [MemberRole::Staff, false],
]);

test('a non-member has no abilities on the business', function () {
    $business = Business::factory()->create();
    $location = Location::factory()->for($business)->create();
    $outsider = User::factory()->memberOf(Business::factory()->create())->create();

    expect(Gate::forUser($outsider)->any(['view', 'manageSettings', 'manageMembers'], $business))->toBeFalse()
        ->and(Gate::forUser($outsider)->allows('update', $location))->toBeFalse();
});
