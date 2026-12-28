<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('the btree_gist extension is enabled', function () {
    expect(DB::table('pg_extension')->where('extname', 'btree_gist')->exists())->toBeTrue();
});

test('an exclusion constraint can mix equality and range overlap', function () {
    DB::statement('CREATE TEMPORARY TABLE gist_probe (resource_id bigint, period tstzrange, EXCLUDE USING gist (resource_id WITH =, period WITH &&))');
    DB::statement("INSERT INTO gist_probe VALUES (1, tstzrange('2026-01-01 09:00+00', '2026-01-01 10:00+00'))");
    DB::statement("INSERT INTO gist_probe VALUES (1, tstzrange('2026-01-01 10:00+00', '2026-01-01 11:00+00'))");

    expect(fn () => DB::statement("INSERT INTO gist_probe VALUES (1, tstzrange('2026-01-01 09:30+00', '2026-01-01 10:30+00'))"))
        ->toThrow(QueryException::class, '23P01');
});
