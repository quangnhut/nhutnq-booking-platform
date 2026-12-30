<?php

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an active business page is found by its slug', function () {
    $business = Business::factory()->create(['slug' => 'demo-clinic']);

    $this->get('/b/demo-clinic')->assertOk()->assertSee($business->name);
});

test('an unknown slug is not found', function () {
    $this->get('/b/no-such-business')->assertNotFound();
});

test('an inactive business is not found', function () {
    Business::factory()->inactive()->create(['slug' => 'closed-clinic']);

    $this->get('/b/closed-clinic')->assertNotFound();
});
