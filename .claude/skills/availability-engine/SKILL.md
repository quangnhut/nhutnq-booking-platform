---
name: availability-engine
description: How to calculate free booking slots in this project. Use when working on availability, slot generation, interval math, resource selection for "anyone", or the availability cache.
---

# Availability engine

## Shape of the code
```
app/Domain/Availability/
  Interval.php              immutable [start, end) in UTC (CarbonImmutable)
  IntervalSet.php           sorted, merged list: union(), subtract(), intersect(), contains()
  AvailabilityInput.php     plain data: service, policy, per-resource working/blocked intervals, now
  AvailabilityCalculator.php  pure: AvailabilityInput → list<Slot>
  Slot.php                  start, end, price, resourceIdsByRequirement
app/Actions/Availability/
  LoadAvailabilityInput.php   database → AvailabilityInput (the ONLY place that queries)
  GetAvailableSlots.php       cache + loader + calculator
```
The calculator must not touch the database, the clock or config. Pass `now` and settings in.
That keeps it fast and testable without the framework.

## Algorithm (per local date)
1. `dayStart`/`dayEnd` = the local date at 00:00 and next day 00:00 in the location timezone, converted to UTC.
2. For each eligible resource:
   - `working` = weekly schedule ranges for that local date (respect `effective_from/until`)
     + `open` exceptions, converted from local wall time to UTC for that date.
   - `blocked` = `closed` exceptions (location + resource) ∪ time off ∪ active allocations.
   - `free` = `working.subtract(blocked)`.
3. Candidate starts: walk in **local time** from each working range start, step `slot_interval_minutes`.
   Convert each candidate to UTC. Skip local times that don't exist (DST gap).
4. Needed range for a start `s`: `[s − buffer_before, s + duration + buffer_after)`.
5. For each requirement: collect resources whose `free` contains the needed range.
   The slot is valid if every requirement has at least `quantity` such resources.
6. Drop starts `< now + min_notice` and `> now + max_advance_days`.
7. Price from `PriceCalculator` at the local start time.

Allocations stored in the database already include buffers, so never add buffers to them again.

## Choosing resources for "anyone"
Sort free resources by booked minutes that day (ascending), then by name. Take the first
`quantity`. This must be deterministic so tests are stable.

## Cache
- Key: `avail:{businessId}:v{version}:{serviceId}:{locationId}:{localDate}:{resourceId|any}`
- TTL 5 minutes. Old versions simply expire; no manual deletes.
- `businesses.version` increments on any change to schedules, exceptions, time off, services, or bookings.
- The cache is for display only. `HoldSlot` never trusts it.

## Tests you must write
Unit tests building `AvailabilityInput` by hand (no database):
- simple day, lunch break, buffers, two requirements, quantity 2
- min notice, max advance, closed exception, extra opening, time off
- DST days in `America/New_York` (spring gap: no 02:30 slot; autumn: no duplicate slot)
- a slot ending exactly at closing time is valid; one minute over is not
- performance: 200 resources × 30 days under 500 ms

## Common mistakes
- Generating slots in UTC (they won't line up with 9:00 local)
- Using `Carbon::now()` inside the calculator
- Treating ranges as closed `[start, end]` (then back-to-back bookings conflict)
- Forgetting the location's exceptions when checking a resource
