---
name: tenant-isolation
description: How business (tenant) data is separated in this project. Use when adding a model, table, route, Livewire component, policy, job, API endpoint or query that touches business data.
---

# Tenant isolation

Every business sees only its own data. A leak here is the worst bug this product can have.

## Building blocks
- `App\Support\CurrentBusiness`: holds the current business.
  - Admin (`/app`): set by middleware from the session, after checking membership.
  - Public (`/b/{slug}`): set by middleware from the slug (active businesses only).
  - API: set from the Sanctum token's business.
  - Jobs and commands: set explicitly from the record being processed. Never rely on a session.
- `BelongsToBusiness` trait on every business-owned model:
  - global scope `where business_id = current`
  - sets `business_id` on create
  - throws if no current business is set (so a missing context fails loudly)
- Child tables (e.g. `booking_allocations`, `schedules`) without `business_id` are reached only
  through their scoped parent.

## Checklist for every new feature
1. Table has `business_id` (indexed) or is reached only through a scoped parent.
2. Model uses `BelongsToBusiness`.
3. Route model binding resolves through the scope (it does by default with the global scope; check it).
4. A policy method authorizes the action, including the member's role.
5. Validation of foreign IDs is scoped: `Rule::exists('resources', 'id')->where('business_id', $businessId)`.
6. Queries using `withoutGlobalScopes()` need a comment explaining why. Prefer not to use it.
7. Cache keys include the business id.
8. Broadcast channels are private and check membership.
9. A test proves business B cannot read, update, delete or use business A's record.

## Test template
```php
it('does not let another business view a service', function () {
    [$a, $b] = [Business::factory()->create(), Business::factory()->create()];
    $service = Service::factory()->for($a)->create();
    $userB = User::factory()->memberOf($b, 'owner')->create();

    actingAs($userB)->withBusiness($b)
        ->get(route('app.services.show', $service))
        ->assertNotFound();
});
```
Also test IDs from another business inside request bodies (e.g. booking a service of business A
with a resource id of business B) → validation error.

## Roles
- owner: everything
- manager: everything except billing and members
- staff: calendar, own bookings, check-in; no settings, no reports unless granted
