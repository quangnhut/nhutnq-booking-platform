<?php

use App\Actions\Members\ChangeMemberRole;
use App\Actions\Members\RemoveMember;
use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->owner = User::factory()->memberOf($this->business)->create();
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);
});

test('an admin page looks up the role once', function () {
    DB::enableQueryLog();
    $this->actingAs($this->manager)->get(route('app.resources.index'))->assertOk();

    $roleQueries = collect(DB::getQueryLog())->filter(fn (array $query) => str_starts_with($query['query'], 'select "role"'));

    expect($roleQueries)->toHaveCount(1);
});

test('a role change or removal applies to the next permission check', function () {
    expect($this->manager->can('manageSettings', $this->business))->toBeTrue();

    app(ChangeMemberRole::class)->handle($this->owner, $this->business, $this->manager, MemberRole::Staff);
    expect($this->manager->can('manageSettings', $this->business))->toBeFalse()
        ->and($this->manager->can('view', $this->business))->toBeTrue();

    app(RemoveMember::class)->handle($this->owner, $this->business, $this->manager);
    expect($this->manager->can('view', $this->business))->toBeFalse();
});

test('roles are remembered per business', function () {
    $other = Business::factory()->create();
    $this->manager->businesses()->attach($other, ['role' => 'staff']);

    expect($this->manager->can('manageSettings', $this->business))->toBeTrue()
        ->and($this->manager->can('manageSettings', $other))->toBeFalse();
});
