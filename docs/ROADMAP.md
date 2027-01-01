# Booking Platform — Roadmap

One phase per Claude Code session. Each phase lists the skills to load, the tasks, the tests
that must pass, and a **checkpoint** where the agent stops and reports.

Start a phase with `/start-phase N`. Review it with `/phase-review N` before moving on.

| # | Phase | Main result |
|---|---|---|
| 0 | Project setup | tooling, CI, Sail |
| 1 | Businesses and tenancy | businesses, members, roles, locations |
| 2 | Catalog | resources, services, requirements, pricing rules |
| 3 | Schedules | working hours, exceptions, time off |
| 4 | Availability engine | correct free slots, cached |
| 5 | Booking core | holds, confirm, cancel, reschedule, no double booking |
| 6 | Public booking page | customers can book online |
| 7 | Payments | deposits, refunds, webhooks |
| 8 | Notifications | confirmations, reminders, .ics |
| 9 | Staff calendar | live calendar, manual bookings, check-in |
| 10 | Vertical features | classes, recurring, waitlist, intake forms |
| 11 | Reports and API | dashboards, REST API |
| 12 | AI assistant | booking chat, MCP tools |
| 13 | Production | load tests, Docker, monitoring |

---

## Phase 0 — Project setup
**Skills:** `laravel-feature`

- [x] `laravel new booking-platform` with the Livewire starter kit and Pest
- [x] Sail with `pgsql,redis,mailpit`; set `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `APP_TIMEZONE=UTC`
- [x] Install Horizon, Larastan, Laravel Boost (`boost:install`, choose Claude Code)
- [x] Composer scripts: `test`, `pint`, `phpstan`
- [x] Migration enabling `btree_gist`
- [x] `config/booking.php` with platform defaults (hold minutes 10, reminders `[1440, 120]`, max advance days 60)
- [x] Tests run on PostgreSQL (a separate `testing` database), not SQLite
- [x] GitHub Actions: PostgreSQL + Redis services; Pint, Larastan, Pest
- [x] Health route `/up`

**Done when:** CI is green; a test proves `btree_gist` is enabled.
**Checkpoint:** stop and report.

---

## Phase 1 — Businesses and tenancy
**Skills:** `tenant-isolation`, `laravel-feature`

- [x] `businesses`, `business_user` (roles: owner, manager, staff), `locations`, `audit_logs`
- [x] `BelongsToBusiness` trait: global scope on the current business, sets `business_id` on create
- [x] `CurrentBusiness` service (set from the session in `/app`, from the slug on public pages)
- [x] Onboarding: create a business (name, slug, vertical, timezone, currency, locale), first location
- [x] Switch between businesses; invite members by email with a role
- [x] `BookingPolicy` value object reading `businesses.settings` with defaults from config
- [x] Policies: owner manages everything, manager manages everything except billing and members, staff sees the calendar and their own bookings
- [x] Settings page for booking rules

**Tests**
- Each role's permissions (allowed and denied)
- Business A cannot see or edit business B's locations, members or settings
- A slug is unique, URL-safe and cannot be a reserved word (`app`, `api`, `admin`)
- `BookingPolicy` falls back to defaults for missing settings

**Checkpoint:** stop and report.

---

## Phase 2 — Catalog
**Skills:** `tenant-isolation`, `laravel-feature`

- [x] `resources` (staff, room, court, equipment); a staff resource can link to a member user
- [x] `services` with kind (`appointment` now, `class` in Phase 10), duration, buffers, slot interval, price, deposit, notice, advance days, approval
- [x] `service_requirements` + `requirement_resource` (e.g. "1 of Dr. A, Dr. B" and "1 of Laser room")
- [x] `pricing_rules` and a pure `PriceCalculator` in `app/Domain/Pricing`
- [x] Admin CRUD for resources and services, with a requirements editor; a page for pricing rules
- [x] Money stored as integer minor units with a currency; a small `Money` value object for formatting

**Tests**
- A service cannot be saved without at least one requirement with enough resources for its quantity
- Requirement resources must belong to the same business and location
- `PriceCalculator`: base price; peak rule; two overlapping rules → highest priority wins; VND (0 decimals) and USD (2 decimals)
- Cross-business tests for resources and services

**Checkpoint:** stop and report.

---

## Phase 3 — Schedules
**Skills:** `timezones`, `tenant-isolation`

- [x] `schedules` (weekly hours per resource, several ranges per day allowed, e.g. 08:00–12:00 and 13:30–17:30)
- [x] `schedule_exceptions` (a location is closed, or a resource has an extra opening)
- [x] `time_off` (UTC instants, entered in local time)
- [x] Weekly schedule editor; "copy Monday to all weekdays"; holiday list per location
- [x] Any change increments `businesses.version`

**Tests**
- Overlapping ranges on the same day are rejected
- `effective_from` / `effective_until` are respected
- Time off entered as 09:00 local in `Asia/Ho_Chi_Minh` is stored as 02:00 UTC
- Version increments on every change

**Checkpoint:** stop and report.

---

## Phase 4 — Availability engine
**Skills:** `availability-engine`, `timezones`

- [ ] `AvailabilityLoader` (database → plain data) and a pure `AvailabilityCalculator` in `app/Domain/Availability`
- [ ] Interval helpers: union, subtract, intersect on half-open ranges
- [ ] Slot generation as described in README §6.1
- [ ] Resource choice for "anyone": fewest booked minutes that day, then by name
- [ ] `GetAvailableSlots` action with Redis cache keyed by business version
- [ ] Debug command `availability:show {service} {date}` printing slots in local time

**Tests (unit, no database)**
- Simple day: 09:00–12:00, 60-min service, 30-min interval → 09:00, 09:30 … 11:00
- Lunch break splits slots; buffers remove the right slots
- Two requirements (doctor + room): a slot exists only when both are free
- Quantity 2 of a group needs two free resources
- Min notice and max advance
- Closed exception, extra opening, time off
- DST: `America/New_York` on the spring and autumn change days produce correct UTC times and no duplicate or missing slots
- 200 resources × 30 days runs under 500 ms

**Checkpoint:** stop and report, with timing numbers.

---

## Phase 5 — Booking core
**Skills:** `booking-concurrency`, `availability-engine`, `tenant-isolation`

- [ ] `customers` (per business), `bookings`, `booking_allocations` with the exclusion constraint from README §5
- [ ] `BookingStatus` enum and allowed transitions in one place
- [ ] Actions: `HoldSlot`, `ConfirmBooking`, `ApproveBooking`, `DeclineBooking`, `CancelBooking`, `RescheduleBooking`, `ExpireHolds`
- [ ] Map SQLSTATE `23P01` to a `SlotNoLongerAvailable` exception
- [ ] `CancellationPolicy` (pure): free, late fee, or not allowed, based on `BookingPolicy`
- [ ] Manage token: 40+ random chars, store `hash('sha256', token)`
- [ ] `bookings:expire-holds` scheduled every minute
- [ ] Every booking change increments `businesses.version` and writes an audit log

**Tests**
- Two holds for the same resource and overlapping time → second fails with `SlotNoLongerAvailable`
- Back-to-back bookings (09:00–10:00 and 10:00–11:00) both succeed
- Buffers block overlapping bookings
- Expired hold no longer blocks a new hold (cleaned in the same transaction)
- Real concurrency: two database connections in parallel (or `pcntl_fork`) → exactly one booking
- Reschedule into a conflict leaves the original unchanged
- Invalid transitions throw (e.g. `completed → cancelled`)
- Cancellation policy at 25 h, 23 h and after start

**Checkpoint:** stop and report.

---

## Phase 6 — Public booking page
**Skills:** `booking-concurrency`, `timezones`, `laravel-feature`

- [ ] `/b/{slug}`: business info, locations, services
- [ ] Booking flow (Livewire): service → location → staff or "anyone" → date → slot → details → confirm
- [ ] Hold countdown; "slot was just taken" message with refreshed slots
- [ ] Customer details form; match an existing customer by email within the business
- [ ] Confirmation page and manage page `/b/{slug}/manage/{token}`: view, reschedule, cancel (policy shown)
- [ ] Rate limits on availability, hold and confirm (per IP and per business)
- [ ] Embeddable widget: `<script>` that opens the booking flow in an iframe
- [ ] Mobile-first layout; Vietnamese and English translations; times shown in the location timezone

**Tests**
- Full happy path (feature test)
- Inactive service or business → 404
- Manage link with a wrong token → 404; token stored hashed
- Rate limit returns 429
- Translations exist for every key in both languages

**Checkpoint:** stop and report, with screenshots.

---

## Phase 7 — Payments
**Skills:** `payments`, `booking-concurrency`

- [ ] `PaymentGateway` interface; `StripeGateway` adapter (Stripe Checkout); `FakeGateway` for tests and local use
- [ ] Deposit or full payment at booking; hold extended while paying (max 30 min)
- [ ] Webhook endpoint `/webhooks/payments/{provider}`: verify, store in `provider_events` (unique), process in a job
- [ ] On success: record payment, confirm booking. Late payment for an expired, now-taken slot → automatic refund + email
- [ ] Refunds on cancellation according to the policy; staff can refund manually
- [ ] `payments:reconcile` hourly for payments stuck in pending

**Tests**
- Same webhook twice → one payment
- Bad signature → 400, nothing stored
- Redirect to the success page without a webhook does not confirm the booking
- Late payment on a taken slot → refund issued
- Cancellation refund amounts at each policy level

**Checkpoint:** stop and report.

---

## Phase 8 — Notifications
**Skills:** `timezones`

- [ ] Notifications: confirmed, pending approval, approved, declined, rescheduled, cancelled, reminder, staff new-booking alert
- [ ] `.ics` attachment with correct UTC times and location
- [ ] `bookings:send-reminders` every 5 minutes; `notification_logs` unique key prevents duplicates
- [ ] Messages use the location timezone and business locale (vi, en)
- [ ] Channel interface so SMS or Zalo can be added later (email only for now)

**Tests**
- Reminder sent once even if the command runs twice
- Reminder not sent for cancelled bookings
- Time in the email is local time; `.ics` times are UTC
- Reminder timing with `travelTo()`

**Checkpoint:** stop and report.

---

## Phase 9 — Staff calendar
**Skills:** `tenant-isolation`, `booking-concurrency`

- [ ] Day and week calendar by resource (columns) with bookings, time off and closed hours
- [ ] Create a booking for a walk-in or phone customer; same actions as the public flow
- [ ] Drag to reschedule (calls `RescheduleBooking`; conflicts show an error)
- [ ] Approve or decline pending bookings; check in; mark no-show; complete
- [ ] Live updates with Reverb on a private business channel
- [ ] Staff role sees only their own column unless given wider access
- [ ] `bookings:complete-past` and `bookings:mark-no-shows`

**Tests**
- Channel authorization: members of that business only
- Staff cannot edit another staff member's bookings
- Drag into a conflict leaves the booking unchanged

**Checkpoint:** stop and report, with screenshots.

---

## Phase 10 — Vertical features
**Skills:** `booking-concurrency`, `availability-engine`

- [ ] **Classes:** `class_sessions`; create sessions (single or weekly); seat booking with `lockForUpdate`; class list on the public page
- [ ] **Recurring bookings:** weekly series up to 26 occurrences; preview with conflicts; book the free ones or change times
- [ ] **Waitlist:** join from a full day; offer with expiry when a slot frees; `waitlist:expire-offers`
- [ ] **Intake forms** (clinics and others): form builder (text, choice, checkbox, date), attached to services, answers encrypted, visible only to owner, manager and the assigned staff

**Tests**
- 20 parallel seat bookings on a 12-seat class → exactly 12 succeed
- Recurring series with 2 conflicts shows them and creates nothing until the customer decides
- Waitlist offer goes to the next person after expiry
- Intake answers are encrypted in the database and hidden from unassigned staff

**Checkpoint:** stop and report.

---

## Phase 11 — Reports and API
**Skills:** `tenant-isolation`, `laravel-feature`

- [ ] Reports: bookings by status, revenue (paid and expected), utilisation per resource (booked ÷ open minutes), no-show rate, top services; date range and location filters; CSV export
- [ ] Sanctum API tokens per business with abilities `read`, `write`
- [ ] `/api/v1`: services, resources, availability, bookings (list, show, hold, confirm, cancel, reschedule), customers
- [ ] API resources that never expose tokens or encrypted fields; cursor pagination; per-token rate limit
- [ ] Outgoing webhooks for `booking.*` events (reuse ideas from the webhook gateway project)
- [ ] `docs/openapi.yaml`

**Tests**
- Utilisation numbers for a known fixture
- Token without `write` cannot book
- Business A token gets 404 for business B's resources

**Checkpoint:** stop and report.

---

## Phase 12 — AI booking assistant
**Skills:** `availability-engine`, `booking-concurrency`

Ask before installing `laravel/ai` and `laravel/mcp`.

- [ ] Chat widget on the public page: customer asks in Vietnamese or English ("Is there a court tomorrow after 6 pm?")
- [ ] Agent tools that call existing Actions only: `list_services`, `find_slots`, `hold_slot`
- [ ] The agent never confirms or pays: it holds the slot and hands the customer to the normal confirm page
- [ ] Rate limit and token budget per business; log conversations without personal data
- [ ] MCP server for business owners: `todays_bookings`, `find_slots`, `cancel_booking` (requires an owner or manager token)

**Tests**
- Tools respect business scoping
- The agent cannot call confirm or payment actions
- Fake AI responses in tests; no real API calls

**Checkpoint:** stop and report.

---

## Phase 13 — Production
**Skills:** `phase-review`

- [ ] Full security review against `CLAUDE.md`; fix every finding
- [ ] Production Docker image (multi-stage, non-root, OPcache) and `docker-compose.prod.yml` (app, Horizon, scheduler, Reverb, PostgreSQL, Redis)
- [ ] Laravel Pulse; JSON logs with `business_id` and `booking_id` (no personal data)
- [ ] k6 tests in `tests/load/`:
  - `availability.js`: 300 requests/second on popular dates, p95 under 200 ms
  - `booking-race.js`: 100 users booking the same slot → exactly 1 booking, everyone else gets "slot taken"
- [ ] Results in `docs/load-test.md`; fix the biggest bottleneck and re-run
- [ ] Backups and restore test documented in `docs/operations.md`
- [ ] Uptime monitor watching `/up` and a demo public page

**Checkpoint:** stop and report the load test results.

---

## Ideas after launch
Google Calendar two-way sync, VNPay and MoMo adapters, Zalo notifications, gift cards and packages
(e.g. 10 sessions), memberships, reviews, custom domains per business, a mobile app using the API.
