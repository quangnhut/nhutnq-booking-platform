<?php

namespace App\Domain\Schedules;

use Carbon\CarbonImmutable;

/**
 * One range of the weekly hours as plain data, optionally only between two local dates (inclusive).
 */
final readonly class WeeklyRange
{
    /**
     * @param  int  $weekday  ISO weekday, 1 (Monday) to 7 (Sunday)
     * @param  string|null  $effectiveFrom  YYYY-MM-DD
     * @param  string|null  $effectiveUntil  YYYY-MM-DD
     */
    public function __construct(
        public int $weekday,
        public TimeRange $time,
        public ?string $effectiveFrom = null,
        public ?string $effectiveUntil = null,
    ) {}

    /**
     * Whether the range is worked on a date, given in the location's timezone.
     */
    public function appliesOn(CarbonImmutable $localDate): bool
    {
        $date = $localDate->format('Y-m-d');

        return $localDate->dayOfWeekIso === $this->weekday
            && ($this->effectiveFrom === null || $date >= $this->effectiveFrom)
            && ($this->effectiveUntil === null || $date <= $this->effectiveUntil);
    }
}
