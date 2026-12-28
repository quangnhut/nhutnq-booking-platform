---
name: booking-concurrency
description: How to create, hold, confirm, reschedule and cancel bookings without double booking. Use for any code that writes bookings, allocations or class seats, or changes booking status.
---

# Booking concurrency

## The rule
The database prevents double booking. PHP never "checks then inserts".

```sql
EXCLUDE USING gist (resource_id WITH =, period WITH &&) WHERE (is_active)
```
`period` is `tstzrange(start, end, '[)')` and already includes buffers.

## Writing allocations from Laravel
Eloquent has no range type, so insert with bindings (never string interpolation):
```php
DB::insert(
    "INSERT INTO booking_allocations (booking_id, resource_id, period, is_active)
     VALUES (?, ?, tstzrange(?::timestamptz, ?::timestamptz, '[)'), true)",
    [$booking->id, $resourceId, $start->utc()->toIso8601String(), $end->utc()->toIso8601String()],
);
```

## HoldSlot transaction
```php
DB::transaction(function () use (...) {
    // 1. free expired holds on the resources we want
    //    UPDATE booking_allocations SET is_active = false
    //    WHERE resource_id IN (...) AND booking_id IN (held bookings with hold_expires_at < now())
    // 2. pick resources (same rule as availability "anyone")
    // 3. insert booking (status held, hold_expires_at, price snapshot)
    // 4. insert allocations
});
```
Catch the exclusion violation and turn it into a domain exception:
```php
try { ... } catch (QueryException $e) {
    if ($e->getCode() === '23P01') {
        throw new SlotNoLongerAvailable();
    }
    throw $e;
}
```
For "anyone", you may retry once with the next free resource before giving up.

## Status changes
- Allowed transitions live only in `BookingStatus::canTransitionTo()`. Every action checks it.
- Load the booking with `lockForUpdate()` before changing status, so a cancel and a payment
  confirmation can't both win.
- Cancelling, expiring or declining sets `is_active = false` on its allocations in the same transaction.
- Reschedule: insert new allocations and deactivate old ones in ONE transaction. On `23P01`,
  roll back; the original stays.
- After commit: increment `businesses.version`, write the audit log, dispatch notifications
  with `afterCommit()`.

## Class seats
No exclusion constraint for seats. Lock the session row:
```php
$session = ClassSession::whereKey($id)->lockForUpdate()->firstOrFail();
if ($session->seats_taken >= $session->capacity) throw new ClassFull();
$session->increment('seats_taken');
```
Cancelling decrements in a transaction with the same lock.

## Tests you must write
- Overlap → second hold fails; back-to-back → both succeed; buffer overlap → fails
- Expired hold does not block
- Real race: run two holds in parallel on separate connections and assert exactly one booking.
  Use `pcntl_fork` or two `DB::connection()` instances with explicit transactions. Must use PostgreSQL.
- Reschedule into conflict → original unchanged
- 20 parallel seat bookings on 12 seats → 12 succeed

## Never
- Never check availability in PHP and then insert without the constraint
- Never use `Cache::lock` as the only protection (locks expire; the constraint doesn't)
- Never delete allocations of cancelled bookings; deactivate them (history and reports need them)
