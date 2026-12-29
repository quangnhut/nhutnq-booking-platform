---
name: timezones
description: Rules for dates, times and timezones in this project. Use for schedules, slots, bookings, reminders, emails, .ics files, reports or any code that converts or displays time.
---

# Timezones

## Storage
| What | Stored as |
|---|---|
| Instants (booking start/end, time off, holds, sent_at) | `timestamptz`, UTC |
| Weekly working hours | `time` (local wall clock) + location's IANA timezone |
| Exceptions | `date` + local `time` |
| Timezone | IANA name, e.g. `Asia/Ho_Chi_Minh`, `America/New_York`. Never `+07:00`. |

`APP_TIMEZONE=UTC`. Business logic never uses the server or app timezone.

## Converting
```php
$tz = $location->timezone;
// local wall time on a date → UTC instant
$utc = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$date} {$time}", $tz)->utc();
// UTC instant → local for display
$local = $booking->starts_at->setTimezone($tz);
```
Always convert per date, because the offset can differ by date (DST).

## DST rules (for locations that have it)
- Spring gap: a local time like 02:30 may not exist. Skip slots in the gap.
- Autumn overlap: 01:30 happens twice. Generate each real UTC instant once.
- A 09:00–17:00 schedule is still 8 hours of local time; compute ranges in local time, then convert.
- Vietnam has no DST, but the platform supports any country, so tests use `America/New_York` too.

## Display
- Customer and staff pages: the **location's** timezone, labelled when it differs from the viewer's.
- Emails and reminders: location timezone and business locale.
- `.ics`: UTC with `Z` suffix.
- API: ISO 8601 with offset, plus the `timezone` field.

## Testing
- Freeze time with `$this->travelTo(CarbonImmutable::parse('2027-03-14 06:00', 'UTC'))`.
- Include: a normal day, both DST change days, a booking crossing midnight local time,
  a location in a different timezone from the business default.

## Common mistakes
- `Carbon::parse('09:00')` (uses the app timezone)
- Adding 24 hours instead of 1 day across DST
- Grouping report data by UTC date instead of local date
