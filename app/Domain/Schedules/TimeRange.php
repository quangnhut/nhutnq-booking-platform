<?php

namespace App\Domain\Schedules;

/**
 * A range [start, end) within one day, in local wall-clock time. An end of 00:00 is the end of the day.
 */
final readonly class TimeRange
{
    /** HH:MM */
    public string $start;

    /** HH:MM, up to 24:00 */
    public string $end;

    /**
     * @param  string  $start  HH:MM or HH:MM:SS
     * @param  string  $end  HH:MM or HH:MM:SS
     */
    public function __construct(string $start, string $end)
    {
        $this->start = substr($start, 0, 5);
        $this->end = str_starts_with($end, '00:00') ? '24:00' : substr($end, 0, 5);
    }

    public function endsAfterStart(): bool
    {
        return $this->end > $this->start;
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    /**
     * @param  list<self>  $others
     */
    public function overlapsAny(array $others): bool
    {
        foreach ($others as $other) {
            if ($this->overlaps($other)) {
                return true;
            }
        }

        return false;
    }
}
