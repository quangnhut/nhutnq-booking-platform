<?php

namespace App\Domain\Schedules;

use Carbon\CarbonImmutable;

/**
 * Turns a date and wall-clock time in a timezone into the UTC instant.
 *
 * When clocks go forward some local times do not exist: the result is null. When they go
 * back some happen twice: earliest() gives the first instant and latest() the second.
 */
final class LocalTime
{
    /**
     * @param  string  $date  YYYY-MM-DD
     * @param  string  $time  HH:MM
     */
    public static function earliest(string $date, string $time, string $timezone): ?CarbonImmutable
    {
        return self::instants($date, $time, $timezone)[0] ?? null;
    }

    /**
     * @param  string  $date  YYYY-MM-DD
     * @param  string  $time  HH:MM
     */
    public static function latest(string $date, string $time, string $timezone): ?CarbonImmutable
    {
        $instants = self::instants($date, $time, $timezone);

        return $instants[1] ?? $instants[0] ?? null;
    }

    /**
     * Every instant at which clocks in the timezone show this date and time, in order.
     *
     * PHP picks one by itself, and not always the same one, so both offsets that apply
     * around the date are tried.
     *
     * @return list<CarbonImmutable>
     */
    private static function instants(string $date, string $time, string $timezone): array
    {
        $wallClock = CarbonImmutable::parse("{$date} {$time}", 'UTC');

        $instants = [];

        foreach ([$wallClock->subDay(), $wallClock->addDay()] as $nearby) {
            $instant = $wallClock->subSeconds($nearby->setTimezone($timezone)->getOffset());

            if ($instant->setTimezone($timezone)->format('Y-m-d H:i') === "{$date} {$time}") {
                $instants[$instant->getTimestamp()] = $instant;
            }
        }

        ksort($instants);

        return array_values($instants);
    }
}
