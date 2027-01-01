# nhutnq-booking-platform
# Booking Platform

An online booking platform for any business that sells time: clinics, salons, spas,
sports courts, studios, tutors, repair shops and more. Each business gets a public booking
page, a staff calendar, payments, reminders and reports.

> **Status:** planned. This README describes the target system. Build progress is tracked in
> `docs/ROADMAP.md`; each phase updates this file when behaviour or commands change.

---

## 1. Features

### For customers
- Book online 24/7 from the business's public page or an embedded widget
- Choose a service, location, staff member (or "anyone") and a time
- Pay a deposit or the full price online, or pay at the venue
- Manage the booking from a private link: reschedule, cancel, add to calendar (.ics)
- Email reminders before the appointment; join a waitlist when a slot is full
- Book recurring slots (for example, a court every Tuesday at 7 pm)

### For businesses
- Several locations, each with its own timezone and opening hours
- Resources: staff, rooms, courts, chairs, equipment
- Services with duration, buffers, price, deposit, capacity and the resources they need
- Peak and off-peak pricing (for example, evening court rates)
- Working hours, holidays, time off and one-off opening changes
- Booking rules: minimum notice, how far ahead people can book, approval required, cancellation and no-show fees
- Live staff calendar, manual bookings, check-in, no-show marking
- Customer list with booking history and private notes
- Reports: bookings, revenue, utilisation, no-show rate
- REST API and an optional AI booking assistant

### How it fits different businesses

| Business | Resources | Typical service setup |
|---|---|---|
| Clinic | doctors, treatment rooms, devices | 30-min consult needs 1 doctor; laser treatment needs 1 doctor + the laser room; intake form; approval optional |
| Salon / spa | stylists, chairs, beds | customer picks a stylist or "anyone"; 10-min cleanup buffer |
| Sports center | courts, pitches | 60/90/120-min rentals on a 30-min grid; peak pricing; recurring weekly bookings |
| Studio / gym | instructors, rooms | group classes with seats (capacity 12) |
| Others | anything bookable | same building blocks |

---

## 2. Tech stack

| Part | Technology | Used for |
|---|---|---|
| Framework | Laravel 13, PHP 8.3+ | application |
| UI | Livewire starter kit | admin area and public booking pages |
| Database | PostgreSQL 16+ with `btree_gist` | all data; exclusion constraint prevents double booking |
| Cache / queues | Redis, Horizon | availability cache, jobs, locks, rate limits |
| Realtime | Reverb | live staff calendar |
| Payments | `PaymentGateway` interface, Stripe first | deposits, refunds; VNPay/MoMo adapters later |
| Mail (local) | Mailpit | view emails during development |
| Tests | Pest, Larastan, Pint, k6 | quality and load tests |
| AI (later) | Laravel AI SDK, Laravel MCP | booking assistant, tools for AI clients |
| Dev | Docker via Sail, Claude Code + Laravel Boost | local environment, AI-assisted development |

---

## 3. Architecture

```
Customer ──▶ Public booking page (/b/{business-slug})
                 │  1. ask for free slots
                 ▼
          Availability engine (read-only, cached in Redis)
                 │  2. hold the chosen slot
                 ▼
          Booking actions ──▶ PostgreSQL (exclusion constraint = no double booking)
                 │  3. pay deposit (optional)
                 ▼
          Payment provider ──webhook──▶ confirm booking
                 │
                 ▼
          Queued jobs: confirmation, reminders, waitlist offers, calendar updates (Reverb)

Staff ──▶ Admin area (/app): calendar, bookings, customers, services, schedules, reports
```

One Laravel application, organised by domain folders. Not microservices: a booking system
needs strong consistency, and one database transaction is the simplest way to get it.

---

## 4. Core concepts

| Term | Meaning |
|---|---|
| **Business** | a tenant: one company using the platform. All data belongs to one business. |
| **Member** | a user who works for a business, with role `owner`, `manager` or `staff`. |
| **Location** | a branch with an address and an IANA timezone (e.g. `Asia/Ho_Chi_Minh`). |
| **Resource** | anything that can only do one thing at a time: a staff member, room, court, device. |
| **Service** | what customers book. Has a duration, buffers, price and resource requirements. Runs at one location: the one its resources are at. |
| **Requirement** | a group of interchangeable resources a service needs, e.g. "1 of: Dr. A, Dr. B". |
| **Schedule** | weekly working hours of a resource, in local time. |
| **Exception** | a date-specific change: a location's holiday or a resource's extra opening. |
| **Time off** | a period when one resource is unavailable. |
| **Booking** | a customer's reservation of a service at a time. |
| **Allocation** | the time range a booking takes on one resource, including buffers. |
| **Hold** | a temporary booking that reserves a slot while the customer checks out. |
| **Class session** | a scheduled group event with a number of seats. |

---

## 5. Data model (PostgreSQL)

| Table | Main columns |
|---|---|
| `businesses` | id (ulid), name, slug (unique), vertical, timezone, currency, locale, settings (json), is_active, version |
| `business_user` | business_id, user_id, role |
| `locations` | id (ulid), business_id, name, address, phone, timezone |
| `resources` | id (ulid), business_id, location_id, type (staff, room, court, equipment), name, user_id (nullable), is_active; unique (business_id, user_id) |
| `services` | id (ulid), business_id, name, kind (appointment, class), duration_minutes, buffer_before, buffer_after, slot_interval_minutes, price, currency, deposit_type (none, fixed, percent), deposit_value, min_notice_minutes, max_advance_days, requires_approval, is_active |
| `service_requirements` | service_id, label, quantity |
| `requirement_resource` | requirement_id, resource_id |
| `pricing_rules` | business_id, service_id (nullable), resource_id (nullable; at least one of the two is set), weekdays (json, 1 = Monday), start_time, end_time, price, currency, priority |
| `schedules` | resource_id, weekday, start_time, end_time, effective_from, effective_until |
| `schedule_exceptions` | business_id, location_id (closed) or resource_id (open), date, type (closed, open), name, start_time, end_time (open only); unique (location_id, date) |
| `time_off` | resource_id, starts_at, ends_at, reason (encrypted) |
| `customers` | id (ulid), business_id, name, email, phone (E.164), notes (encrypted), marketing_consent; unique (business_id, email) |
| `bookings` | id (ulid), business_id, location_id, service_id, customer_id, class_session_id (nullable), series_id (nullable), starts_at, ends_at, status, hold_expires_at, price, deposit_amount, paid_amount, currency, source (web, admin, api, ai), manage_token_hash, cancelled_at, cancel_reason |
| `booking_allocations` | booking_id, resource_id, period (tstzrange, includes buffers), is_active |
| `class_sessions` | service_id, location_id, starts_at, ends_at, capacity, seats_taken |
| `booking_series` | business_id, customer_id, service_id, rule (weekly), starts_on, occurrences |
| `payments` | booking_id, provider, provider_ref, type (deposit, balance, refund), amount, currency, status |
| `provider_events` | provider, event_id (unique per provider), payload, processed_at |
| `waitlist_entries` | business_id, service_id, customer_id, wanted_from, wanted_until, status, offered_until |
| `intake_forms`, `intake_responses` | form fields (json); answers (encrypted json) |
| `notification_logs` | booking_id, type, channel, sent_at; unique (booking_id, type, channel) |
| `audit_logs` | business_id, user_id, action, subject_type, subject_id, meta (ids and keys only, no personal data), created_at |

**Double-booking protection** (the most important line in the schema):

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE booking_allocations
  ADD CONSTRAINT no_overlapping_allocations
  EXCLUDE USING gist (resource_id WITH =, period WITH &&)
  WHERE (is_active);
```

PostgreSQL refuses any two active allocations of the same resource whose time ranges overlap,
even when two requests arrive in the same millisecond. Ranges are half-open `[start, end)`,
so a 9:00–10:00 booking and a 10:00–11:00 booking do not conflict.

---

## 6. Business logic

### 6.1 Availability (finding free slots)
Input: service, location, local date range, optional chosen resource.

1. Convert each local day to a UTC range with the location's timezone.
2. For every eligible resource of every requirement, build its **free intervals**:
   weekly schedule for that local date
   \+ `open` exceptions
   − `closed` exceptions of the location
   − time off
   − active allocations (which already include buffers).
3. Generate candidate start times in **local time**, every `slot_interval_minutes` from the
   opening time, so slots line up with 9:00, 9:30 and so on.
4. A candidate fits when, for every requirement, at least `quantity` resources are free for
   `[start − buffer_before, start + duration + buffer_after)`.
5. Remove starts earlier than `now + min_notice` or later than `now + max_advance_days`.
6. Attach the price from pricing rules (highest priority matching rule, otherwise the service price).

Class services skip steps 2–4: availability is the list of sessions with `seats_taken < capacity`.

The engine is pure PHP in `app/Domain/Availability` with no database calls; a loader fetches the
data first. Results are cached in Redis per service, location and date, with the business
`version` in the key. Any change to schedules, holidays, time off, resources, services, pricing rules,
locations, booking rules or bookings increments the version, just after the change is committed.
The cache only affects what customers see; the booking step always re-checks in the database.

**Entering schedules** (owners and managers, all times in the location's timezone):
- **Weekly hours** of a resource: several ranges per day that do not overlap. An end of 00:00 means
  midnight; a night shift is entered on both days. "Copy Monday" fills Tuesday to Friday.
  `effective_from` and `effective_until` exist in the table, but the editor does not offer dates yet.
- **Holidays** close a whole location for whole days. They win over extra openings.
- **Extra openings** add hours to one resource on one date.
- **Time off** blocks one resource. It is stored in UTC. A local time skipped by a clock change is
  refused, and an hour that happens twice is covered both times.

### 6.2 Booking lifecycle

```
            ┌──────────▶ expired            (hold timed out)
            │
 held ──────┼──────────▶ pending_approval ──▶ confirmed
            │                                   │
            └──────────▶ confirmed ─────────────┼──▶ checked_in ──▶ completed
                                                ├──▶ cancelled
                                                └──▶ no_show
```

1. **Hold:** the customer picks a slot. In one transaction the app deactivates expired holds on
   the same resources, chooses resources, and inserts the booking (`held`, `hold_expires_at` =
   now + 10 minutes) with its allocations. If PostgreSQL reports an exclusion violation
   (SQLSTATE `23P01`), the customer sees "this time was just taken" and fresh slots.
2. **Details and payment:** the customer enters contact details and pays if a deposit is required.
   The hold is extended to cover the payment session (max 30 minutes).
3. **Confirm:** without payment, confirm right away. With payment, confirm when the verified
   payment webhook arrives. Services with `requires_approval` go to `pending_approval` and staff
   approve or decline.
4. **Expire:** `bookings:expire-holds` runs every minute, marks old holds `expired` and
   deactivates their allocations.
5. **Reschedule:** one transaction inserts the new allocations and deactivates the old ones.
   If the new time conflicts, nothing changes.
6. **Cancel:** frees the allocations, applies the cancellation policy (refund or fee), and offers
   the slot to the waitlist.
7. **After the visit:** staff check customers in; `bookings:complete-past` marks finished
   bookings `completed`; no-shows are marked by staff or automatically after a grace period if the
   business enables it.

**Choosing a resource for "anyone":** pick the free resource with the fewest booked minutes that
day, then by name, so work is spread evenly and results are repeatable in tests.

### 6.3 Booking rules per business (`BookingPolicy`)

| Setting | Example |
|---|---|
| `hold_minutes` | 10 |
| `min_notice_minutes` (service can override) | 120 |
| `max_advance_days` (service can override) | 60 |
| `cancel_free_until_hours` | 24 hours before start |
| `late_cancel_fee` | 50 % of price, or the deposit is kept |
| `reschedule_until_hours` | 12 |
| `no_show_fee` / `auto_no_show_after_minutes` | keep deposit / 30 |
| `reminder_minutes` | `[1440, 120]` minutes before start |
| `customer_fields` | which fields are required (phone, email) |

Settings live in `businesses.settings` and are read through `App\Domain\Policies\BookingPolicy`;
missing or invalid values fall back to `config/booking.php`. Owners and managers edit them under
**Booking rules**. Implemented so far: hold, notice, advance days, free cancellation, reschedule
window and reminders. Fees, no-show handling and `customer_fields` arrive with the phases that use them.

### 6.4 Services and pricing
- A service needs at least one requirement. Each requirement needs enough active resources for its
  quantity (a switched-off service may list inactive ones), a resource can be in only one requirement of a service, and all of them must be at the
  same location. A business with several branches creates the service once per branch.
- Resources and services are switched off, not deleted, because past bookings refer to them.
- Base price on the service, in integer minor units of the business currency.
- Pricing rules override it by weekday and time window, for a service or a resource
  (for example, courts after 17:00 on weekdays cost more). The highest `priority` rule wins; on a
  tie, the oldest rule.
- The booking's local start time decides the price. A window includes its start but not its end;
  an end of 00:00 means the end of the day.
- A rule for a resource alone sets the same price for every service that uses it, whatever the duration.
- A rule for a service and a resource together is only accepted when the service uses that resource.
- The price is saved on the booking at hold time, so later price changes don't affect it.
- Deposit = fixed amount or percentage of the price.

Owners and managers edit rules under **Pricing rules**. `App\Domain\Pricing\PriceCalculator` applies them.

### 6.5 Payments
- All providers sit behind a `PaymentGateway` interface: `createCheckout`, `refund`, `verifyWebhook`, `parseEvent`.
- Stripe Checkout is the first adapter; VNPay and MoMo can be added later without changing booking logic.
- Webhooks are verified, stored in `provider_events` (unique per provider event id, so duplicates
  are ignored) and processed by a queued job.
- A booking counts as paid only after a verified webhook. A late payment for an expired hold is
  refunded automatically if the slot is no longer free.

### 6.6 Notifications
- Booking confirmed, rescheduled, cancelled, reminders, waitlist offers, staff alerts for new bookings.
- Email first, with an `.ics` attachment; SMS or Zalo can be added behind a channel interface.
- `bookings:send-reminders` runs every 5 minutes. `notification_logs` has a unique key, so a
  reminder is never sent twice even if the command overlaps.
- Times in messages use the **location's** timezone and the business locale.

### 6.7 Classes, recurring bookings and waitlist
- **Classes:** booking a seat locks the session row (`SELECT ... FOR UPDATE`), checks
  `seats_taken < capacity`, then increments it in the same transaction.
- **Recurring:** a series creates each occurrence as its own booking. Conflicts are listed for the
  customer to accept or change; they are never skipped silently.
- **Waitlist:** when a matching slot frees up, the first entry gets an offer with a short expiry
  (for example 15 minutes); if it expires, the next entry is offered.

---

## 7. Getting started

Requirements: Docker Desktop (or Docker Engine), Git. PHP and Composer on your machine are
only needed for the first `composer install`. The app runs on port 8989 (`APP_PORT` in `.env`).

```bash
git clone <your-repo-url> booking-platform
cd booking-platform
cp .env.example .env

composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed          # includes demo clinic, salon and sports center
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

In other terminals:

```bash
./vendor/bin/sail artisan horizon                 # queue workers
./vendor/bin/sail artisan schedule:work           # scheduled commands
./vendor/bin/sail artisan reverb:start            # live calendar
```

| URL | What |
|---|---|
| http://localhost:8989 | app (log in with the demo owner shown by the seeder) |
| http://localhost:8989/onboarding | create a business; a new user without one is sent here |
| http://localhost:8989/b/demo-clinic | public booking page |
| http://localhost:8989/horizon | queue dashboard |
| http://localhost:8025 | Mailpit (emails) |

Tip: add `alias sail='./vendor/bin/sail'` to your shell profile.

### Useful commands

| Command | Purpose |
|---|---|
| `sail artisan migrate:fresh --seed` | reset the database with demo data |
| `sail test` | run all tests |
| `sail test --filter=Availability` | run some tests |
| `sail composer pint` | fix code style |
| `sail composer phpstan` | static analysis |
| `sail artisan boost:install` | set up Laravel Boost for Claude Code |
| `k6 run tests/load/booking-race.js` | concurrency load test (Phase 13) |

### Scheduled commands (registered in `routes/console.php`)

| Command | Every | Does |
|---|---|---|
| `bookings:expire-holds` | 1 min | expires old holds and frees their slots |
| `bookings:send-reminders` | 5 min | sends due reminders once |
| `bookings:complete-past` | 15 min | marks finished bookings completed |
| `bookings:mark-no-shows` | 15 min | auto no-show if the business enabled it |
| `waitlist:expire-offers` | 1 min | moves expired offers to the next customer |
| `payments:reconcile` | hourly | checks pending payments against the provider |

---

## 8. Testing strategy
- **Unit tests** for pure logic: availability, pricing, cancellation policy, timezone conversion.
  Include DST cases (for example `America/New_York` in March and November) even though Vietnam has no DST.
- **Feature tests** for every action and endpoint, including a cross-business access test for each resource.
- **Concurrency tests** against real PostgreSQL: two transactions booking the same slot → exactly one wins.
- **Load test** with k6: many users booking the same popular slot → one booking, no errors other than "slot taken".

---

## 9. Project structure

```
app/
  Actions/            Booking, Availability, Payments, Customers ... (one class per use case)
  Domain/             pure logic: Availability, Pricing, Policies (no database)
  Enums/              BookingStatus, ResourceType, ServiceKind, ...
  Http/Controllers/   thin controllers, webhooks, API
  Livewire/           Admin/ and Public/ components
  Models/             Eloquent models (BelongsToBusiness trait)
  Payments/           PaymentGateway interface and adapters
  Policies/
config/booking.php    platform defaults
docs/ROADMAP.md       build plan
.claude/skills/       Claude Code skills for this project
tests/Unit, tests/Feature, tests/load
```

---

## 10. Working with Claude Code
- `CLAUDE.md`: rules Claude Code reads every session.
- `docs/ROADMAP.md`: the build plan, one phase per session, with checkboxes.
- `.claude/skills/`: guides for the hard parts. Claude Code loads them when a task matches,
  and you can run some directly:
  - `/start-phase 3` starts a roadmap phase in plan mode
  - `/phase-review 3` reviews a finished phase

| Skill | Covers |
|---|---|
| `availability-engine` | slot calculation, caching, tests |
| `booking-concurrency` | holds, exclusion constraint, locking, race tests |
| `tenant-isolation` | business scoping, policies, cross-tenant tests |
| `timezones` | UTC storage, local schedules, DST |
| `payments` | gateway interface, webhooks, refunds |
| `laravel-feature` | how to add a feature end to end in this codebase |
| `start-phase` | the workflow for starting a roadmap phase |
| `phase-review` | review checklist after a phase |

---

## 11. Security and privacy
- Every business's data is isolated by global scopes and policies, with tests for each resource.
- Public endpoints (availability, hold, booking) are rate-limited per IP and per business.
- Manage-booking links use long random tokens, stored only as hashes.
- Customer notes and intake answers are encrypted; personal data is never written to logs.
- Payment webhooks are verified and idempotent. No card data touches the app.
- Health-related intake data needs extra care: collect only what the clinic needs, and follow the
  privacy law of the country where the business operates.
- Businesses can export and delete a customer's data.

---

## 12. Deployment (Phase 13)
Production Docker image (multi-stage, non-root, OPcache) and `docker-compose.prod.yml` with
app, Horizon, scheduler, Reverb, PostgreSQL and Redis. Health check at `/up`, monitoring with
Laravel Pulse, daily database backups, and your uptime monitor watching the public pages.
