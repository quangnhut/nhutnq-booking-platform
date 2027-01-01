<?php

namespace App\Actions\Schedules;

use App\Actions\Audit\RecordAudit;
use App\Actions\Businesses\IncrementBusinessVersion;
use App\Enums\ScheduleExceptionType;
use App\Models\Location;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Closes a location for whole days, from the first to the last local date. Every date is its
 * own row, so one day can be opened again later.
 */
final class AddHolidays
{
    private const MAX_DAYS = 366;

    public function __construct(
        private RecordAudit $recordAudit,
        private IncrementBusinessVersion $incrementBusinessVersion,
    ) {}

    /**
     * @param  string  $from  YYYY-MM-DD
     * @param  string  $until  YYYY-MM-DD, the same as $from or later
     */
    public function handle(User $by, Location $location, string $from, string $until, ?string $name): void
    {
        $first = CarbonImmutable::parse($from, 'UTC');
        $days = (int) $first->diffInDays(CarbonImmutable::parse($until, 'UTC')) + 1;

        if ($days > self::MAX_DAYS) {
            throw ValidationException::withMessages([
                'until' => __('Add at most :count days at a time.', ['count' => self::MAX_DAYS]),
            ]);
        }

        $rows = array_map(fn (int $day) => [
            'date' => $first->addDays($day)->toDateString(),
            'type' => ScheduleExceptionType::Closed,
            'name' => $name,
        ], range(0, $days - 1));

        try {
            DB::transaction(function () use ($by, $location, $rows) {
                $location->holidays()->createMany($rows);

                $this->recordAudit->handle('holidays.added', $by, $location);
                $this->incrementBusinessVersion->handle();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['from' => __('One of these days is already a holiday.')]);
        }
    }
}
