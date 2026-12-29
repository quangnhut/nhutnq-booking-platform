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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `vendor/bin/sail artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
