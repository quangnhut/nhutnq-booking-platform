<?php

use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('businesses use ULID keys and have a unique slug', function () {
    $business = Business::factory()->create(['slug' => 'demo-clinic']);

    expect(Str::isUlid($business->id))->toBeTrue()
        ->and(fn () => Business::factory()->create(['slug' => 'demo-clinic']))
        ->toThrow(QueryException::class, '23505');
});

test('a user can be a member of a business only once', function () {
    $business = Business::factory()->create();
    $user = User::factory()->memberOf($business, MemberRole::Manager)->create();

    expect($user->roleIn($business))->toBe(MemberRole::Manager)
        ->and(fn () => $user->businesses()->attach($business, ['role' => 'staff']))
        ->toThrow(QueryException::class, '23505');
});

test('a user who is not a member has no role', function () {
    expect(User::factory()->create()->roleIn(Business::factory()->create()))->toBeNull();
});

test('business-owned tables have an indexed business_id', function (string $table) {
    $indexed = collect(DB::select(
        'select indexdef from pg_indexes where tablename = ?',
        [$table],
    ))->contains(fn (object $index) => preg_match('/\(business_id[,)]/', $index->indexdef) === 1);

    expect($indexed)->toBeTrue();
})->with(['business_user', 'locations', 'audit_logs']);

test('timestamps are stored as timestamptz', function () {
    $type = DB::scalar(
        "select data_type from information_schema.columns where table_name = 'locations' and column_name = 'created_at'"
    );

    expect($type)->toBe('timestamp with time zone');
});

test('deleting a business removes its locations', function () {
    $location = Location::factory()->create();

    $location->business->delete();

    expect(DB::table('locations')->where('id', $location->id)->exists())->toBeFalse();
});
