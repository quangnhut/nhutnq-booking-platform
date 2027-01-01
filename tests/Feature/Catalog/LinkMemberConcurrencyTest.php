<?php

use App\Actions\Members\RemoveMember;
use App\Actions\Resources\CreateResource;
use App\Actions\Resources\UpdateResource;
use App\Enums\ResourceType;
use App\Models\Business;
use App\Models\Location;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Two connections must see the same rows, so data is committed and removed again afterwards.
uses(DatabaseTruncation::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->owner = User::factory()->memberOf($this->business)->create();
    $this->doctor = User::factory()->memberOf($this->business, 'staff')->create();
    $this->withBusiness($this->business);

    $data = [
        'location_id' => $this->location->id,
        'type' => ResourceType::Staff,
        'name' => 'Dr. A',
        'user_id' => $this->doctor->id,
        'is_active' => true,
    ];
    $unlinked = Resource::factory()->at($this->location)->create();

    $this->create = fn () => app(CreateResource::class)->handle($this->owner, $data);
    $this->update = fn () => app(UpdateResource::class)->handle($this->owner, $unlinked, $data);
    $this->remove = fn () => app(RemoveMember::class)->handle($this->owner, $this->business, $this->doctor);
});

afterEach(function () {
    $this->truncateDatabaseTables();
});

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
        $waiting = DB::scalar('select count(*) from pg_locks where not granted') > 0;
    }

    DB::commit();
    $result = trim((string) fgets($parent));
    posix_kill($pid, SIGKILL);
    pcntl_waitpid($pid, $status);

    expect($waiting)->toBeTrue('The second action did not wait for the first.');

    return $result;
}

test('two people linking the same member: the second gets a form error', function (string $link) {
    expect(raceAgainst($this->create, $this->{$link}))->toBe('userId')
        ->and(Resource::where('user_id', $this->doctor->id)->count())->toBe(1);
})->with(['create', 'update']);

test('linking a member who is being removed is refused', function (string $link) {
    expect(raceAgainst($this->remove, $this->{$link}))->toBe('userId')
        ->and(Resource::whereNotNull('user_id')->count())->toBe(0);
})->with(['create', 'update']);

test('removing a member who is being linked clears the new link', function (string $link) {
    expect(raceAgainst($this->{$link}, $this->remove))->toBe('ok')
        ->and(Resource::whereNotNull('user_id')->count())->toBe(0)
        ->and($this->doctor->roleIn($this->business))->toBeNull();
})->with(['create', 'update']);
