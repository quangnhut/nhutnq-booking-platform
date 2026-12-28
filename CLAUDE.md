# CLAUDE.md — Booking Platform

A multi-tenant booking platform. Any business (clinic, salon, sports center, studio,
and others) can publish its services and let customers book online.

- What the system does and how its logic works: `README.md`
- What to build next, phase by phase: `docs/ROADMAP.md`
- Detailed how-to guides for the risky parts: `.claude/skills/` (load the matching skill before you work in that area)

## Stack
- PHP 8.3+, Laravel 13, Laravel Sail (Docker)
- PostgreSQL 16+ with the `btree_gist` extension (main data, double-booking protection)
- Redis (queues, cache, locks, rate limits), Horizon (queues), Reverb (live calendar)
- Livewire starter kit (admin and public booking pages)
- Pest (tests), Larastan level 6+, Pint

Run everything through Sail: `./vendor/bin/sail artisan ...`, `./vendor/bin/sail test`.

## How to work
1. Work on ONE phase at a time, as named in the prompt. Do not start the next phase.
2. Before coding, read the phase in `docs/ROADMAP.md`, load the skills it lists, and write a short plan
   with a check for every step:
   ```
   1. [Step] → verify: [test or command that proves it works]
   2. [Step] → verify: [...]
   ```
3. Make one commit per task, with a message like `phase-5: add booking holds`.
4. After each task, run all three. All must pass before you commit:
   ```
   ./vendor/bin/sail test
   ./vendor/bin/sail composer pint -- --test
   ./vendor/bin/sail composer phpstan
   ```
   Never delete, skip or weaken a failing test to make it pass.
5. At the end of a phase, tick its checkboxes in `docs/ROADMAP.md` and update `README.md` if
   behaviour or commands changed. Then stop and report: what you built, what you decided,
   what is left, any unrelated problems you noticed, and how to test it by hand.

## Behaviour guidelines
These favour care over speed. For trivial tasks, use judgment.

### 1. Think before coding
- State your assumptions. If you are unsure, ask instead of guessing.
- If a requirement can be read more than one way, list the readings. Don't pick one silently.
- If a simpler approach exists than the roadmap describes, say so before building. Push back when it is warranted.
- If something is unclear or conflicts with existing code, stop, name what is confusing, and ask.

### 2. Simplicity first
- Write the minimum code that meets the current phase. Nothing speculative.
- No features, options or settings beyond what the roadmap or I ask for. Interfaces and settings
  that the roadmap names (for example `PaymentGateway`, business booking policies) count as asked for.
- No abstractions for code used in one place.
- No error handling for impossible cases. Real failures are not impossible: two customers taking
  the same slot, a payment webhook arriving twice, an expired hold, a DST change. Handle those.
- If you wrote 200 lines and it could be 50, rewrite it. Ask: "Would a senior engineer call this overcomplicated?"

### 3. Surgical changes
- Touch only what the task needs. Every changed line should trace back to the task.
- Don't "improve" nearby code, comments or formatting, and don't refactor what isn't broken.
- Match the existing style, even if you would do it differently.
- Remove imports, variables and functions that your own change made unused. Leave older dead code
  alone and mention it in your report.

### 4. Goal-driven execution
- Turn each task into something you can verify:
  - "Add validation" → write tests for invalid input, then make them pass
  - "Fix a bug" → write a test that reproduces it, then make it pass
  - "Refactor" → tests pass before and after
- Keep working until the checks pass. Never report a task as done on "it should work".

## Non-negotiable rules
- **Tenant isolation:** every business-owned model uses the `BelongsToBusiness` trait (global scope).
  Every controller and Livewire action is authorized by a policy. Every new resource gets a test
  proving business A cannot read, change or book against business B's data. → skill `tenant-isolation`
- **No double booking:** the database decides, not PHP. Resource allocations are protected by a
  PostgreSQL exclusion constraint. Never replace it with a "check then insert" in PHP.
  → skill `booking-concurrency`
- **Time:** store every instant as `timestamptz` in UTC. Store schedules as local wall-clock times
  plus the location's IANA timezone. Never use the server timezone for business logic.
  → skill `timezones`
- **Availability is read-only:** the availability engine never writes. Its cache only speeds up
  display; the booking transaction always re-checks. → skill `availability-engine`
- **Money:** integers in the currency's minor unit (VND has 0 decimals, USD has 2), plus a currency code.
  Never floats.
- **Payments:** a booking is paid only when a verified provider webhook says so, never because the
  customer was redirected to a success page. → skill `payments`
- **Personal data:** customer notes and intake answers use the `encrypted` cast. Never log names,
  emails, phone numbers or intake answers. Manage-booking tokens are stored hashed.
- **Tests:** no real network (`Http::preventStrayRequests()`); use `$this->travelTo()` for time;
  run tests that touch exclusion constraints against PostgreSQL, not SQLite.
- Do not add a Composer or npm package that the roadmap does not name without asking me first.

## Conventions
- Public IDs are ULIDs (businesses, bookings, customers, services, resources).
- Every status column is a PHP backed enum in `app/Enums`.
- Business logic lives in `app/Actions` (one class, one job, `handle()` method).
  Controllers, Livewire components and queued jobs stay thin and call Actions.
- Pure logic with no database access (availability calculation, pricing, cancellation policy)
  lives in `app/Domain` and has fast unit tests.
- Business settings (hold minutes, cancellation window, reminders) live in the `businesses.settings`
  JSON column, read through a typed `BookingPolicy` value object.
- Platform-wide defaults live in `config/booking.php`.
