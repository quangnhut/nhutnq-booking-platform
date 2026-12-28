<?php

use Illuminate\Support\Facades\DB;

test('the app timezone is UTC', function () {
    expect(config('app.timezone'))->toBe('UTC');
});

test('database sessions use UTC even when the server default is another timezone', function () {
    $database = DB::connection()->getDatabaseName();
    DB::statement("ALTER DATABASE \"{$database}\" SET timezone TO 'Asia/Ho_Chi_Minh'");

    try {
        DB::reconnect();

        expect(DB::selectOne('show timezone')->TimeZone)->toBe('UTC');
    } finally {
        DB::statement("ALTER DATABASE \"{$database}\" RESET timezone");
        DB::reconnect();
    }
});
