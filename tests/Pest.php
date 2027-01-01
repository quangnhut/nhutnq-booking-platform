<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Runs $second in another process while $first is done but not committed, and commits $first
 * once $second waits for it. Returns how $second ended: "ok", the invalid field, or the error.
 */
function raceAgainst(Closure $first, Closure $second): string
{
    // Each process needs its own connection.
    DB::disconnect();
    [$parent, $child] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
    $pid = pcntl_fork();

    if ($pid === 0) {
        fgets($child);

        try {
            $second();
            $result = 'ok';
        } catch (ValidationException $e) {
            $result = (string) array_key_first($e->errors());
        } catch (Throwable $e) {
            $result = $e::class;
        }

        fwrite($child, $result."\n");
        // Ends this process without running the test runner's shutdown code twice.
        posix_kill(getmypid(), SIGKILL);
    }

    stream_set_timeout($parent, 10);
    DB::beginTransaction();
    $first();
    fwrite($parent, "go\n");

    $waiting = false;
    for ($i = 0; $i < 100 && ! $waiting; $i++) {
        usleep(20_000);
        $waiting = DB::scalar(
            "select count(*) from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'"
        ) > 0;
    }

    DB::commit();
    $result = trim((string) fgets($parent));
    posix_kill($pid, SIGKILL);
    pcntl_waitpid($pid, $status);

    expect($waiting)->toBeTrue('The second action did not wait for the first.');

    return $result;
}
