<?php

use App\Http\Middleware\SetCurrentBusiness;
use App\Models\Business;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware(['web', 'auth', 'business'])
        ->get('/_test/current-business', fn () => app(CurrentBusiness::class)->id());
});

test('it uses the business selected in the session when the user is a member', function () {
    [$first, $second] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($first)->memberOf($second, 'staff')->create();

    $this->actingAs($user)
        ->withSession([SetCurrentBusiness::SESSION_KEY => $second->id])
        ->get('/_test/current-business')
        ->assertOk()
        ->assertContent($second->id);
});

test('it ignores a session business the user is not a member of', function () {
    [$mine, $other] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($mine)->create();

    $this->actingAs($user)
        ->withSession([SetCurrentBusiness::SESSION_KEY => $other->id])
        ->get('/_test/current-business')
        ->assertOk()
        ->assertContent($mine->id)
        ->assertSessionHas(SetCurrentBusiness::SESSION_KEY, $mine->id);
});

test('it falls back to the first business the user joined', function () {
    [$first, $second] = Business::factory()->count(2)->create();
    $user = User::factory()->memberOf($first)->memberOf($second)->create();

    $this->actingAs($user)
        ->get('/_test/current-business')
        ->assertContent($first->id);
});
