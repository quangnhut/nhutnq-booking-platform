<?php

namespace App\Domain\Pricing;

use Carbon\CarbonImmutable;

/**
 * A pricing rule as plain data. The time window is [start, end) in local wall-clock time.
 */
final readonly class PriceRule
{
    /**
     * @param  list<int>  $weekdays  ISO weekdays, 1 (Monday) to 7 (Sunday)
     * @param  string  $startTime  HH:MM:SS
     * @param  string  $endTime  HH:MM:SS; 00:00:00 is the end of the day
     * @param  int  $price  minor units
     */
    public function __construct(
        public int $id,
        public ?string $serviceId,
        public ?string $resourceId,
        public array $weekdays,
        public string $startTime,
        public string $endTime,
        public int $price,
        public int $priority,
    ) {}

    /**
     * @param  list<string>  $resourceIds
     */
    public function matches(string $serviceId, array $resourceIds, CarbonImmutable $localStart): bool
    {
        $time = $localStart->format('H:i:s');
        $end = $this->endTime === '00:00:00' ? '24:00:00' : $this->endTime;

        return ($this->serviceId === null || $this->serviceId === $serviceId)
            && ($this->resourceId === null || in_array($this->resourceId, $resourceIds, true))
            && in_array($localStart->dayOfWeekIso, $this->weekdays, true)
            && $time >= $this->startTime
            && $time < $end;
    }
}
