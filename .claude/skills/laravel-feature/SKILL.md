---
name: laravel-feature
description: The standard way to add a feature end to end in this codebase (migration, model, enum, action, policy, Livewire or controller, tests). Use when building any new screen, endpoint or use case.
---

# Adding a feature

Follow this order. Write the tests early; they are the definition of done.

1. **Migration**
   - ULID primary key for public records: `$table->ulid('id')->primary()`
   - `business_id` foreign key + index for business-owned tables
   - money: `unsignedBigInteger` + `char(3)` currency
   - instants: `timestampTz`
2. **Enum** in `app/Enums` for any status or type column; cast it on the model.
3. **Model**
   - `HasUlids`, `BelongsToBusiness`, casts (`encrypted` for private text, enums, `immutable_datetime`)
   - factory with useful states (`->confirmed()`, `->forLocation($l)`)
4. **Action** in `app/Actions/<Area>/<Verb><Noun>.php`
   ```php
   final class CancelBooking
   {
       public function handle(Booking $booking, User|Customer $by, ?string $reason = null): Booking
       {
           return DB::transaction(function () use (...) { ... });
       }
   }
   ```
   - one public `handle()`; dependencies through the constructor
   - transactions here, not in controllers
   - throws domain exceptions (`SlotNoLongerAvailable`, `InvalidBookingTransition`)
5. **Policy** method for every action; register checks in the controller or Livewire component.
6. **Form request** or Livewire validation; IDs validated with business-scoped `Rule::exists`.
7. **Controller / Livewire component**: authorize, validate, call the action, return. No business logic.
8. **Routes**: admin under `/app` (auth + business middleware), public under `/b/{slug}`, API under `/api/v1`.
9. **Translations**: add keys in `lang/en` and `lang/vi`.
10. **Tests (Pest)**
    - action: happy path, each failure case
    - feature: HTTP/Livewire request, authorization per role, cross-business access
    - pure domain code: unit tests without the database

## Run before committing
```bash
./vendor/bin/sail test
./vendor/bin/sail composer pint -- --test
./vendor/bin/sail composer phpstan
```

## Use Laravel Boost
Use Boost's `search-docs` tool for Laravel 13 APIs instead of guessing, and its database
schema tool to check columns before writing queries.
