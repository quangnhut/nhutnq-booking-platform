<?php

use App\Http\Middleware\SetCurrentBusiness;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a member can switch to another of their businesses', function () {
    [$first, $second] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($first)->memberOf($second, 'staff')->create();

    $this->actingAs($user)
        ->withSession([SetCurrentBusiness::SESSION_KEY => $first->id])
        ->post(route('businesses.switch', $second))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas(SetCurrentBusiness::SESSION_KEY, $second->id);
});

test('a user cannot switch to a business they are not a member of', function () {
    [$mine, $theirs] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($mine)->create();

    $this->actingAs($user)
        ->withSession([SetCurrentBusiness::SESSION_KEY => $mine->id])
        ->post(route('businesses.switch', $theirs))
        ->assertForbidden()
        ->assertSessionHas(SetCurrentBusiness::SESSION_KEY, $mine->id);
});

test('the switcher lists only the user\'s own businesses', function () {
    [$mine, $theirs] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($mine)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($mine->name)
        ->assertDontSee($theirs->name);
});
