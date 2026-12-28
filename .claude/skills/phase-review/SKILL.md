---
name: phase-review
description: Strict review of a finished roadmap phase before moving on. Run as /phase-review <number>.
disable-model-invocation: true
---

# Review phase $ARGUMENTS

Act as a strict senior reviewer. Do not change code. Look at the commits for Phase $ARGUMENTS
(`git log --oneline --grep="phase-$ARGUMENTS"`) and the code they touch.

Check each item and give file:line evidence for every problem:

**Correctness**
- [ ] Every checkbox in the phase is really done and tested
- [ ] Booking writes rely on the exclusion constraint or row locks, never check-then-insert
- [ ] Status changes go through `BookingStatus::canTransitionTo()` with the row locked
- [ ] Times: UTC storage, local-time slot generation, no app-timezone parsing
- [ ] Money: integers + currency, no floats

**Security**
- [ ] Every business-owned model uses `BelongsToBusiness`; every action has a policy
- [ ] Cross-business tests exist for every new resource
- [ ] Foreign IDs in requests validated with a business-scoped `exists` rule
- [ ] No personal data or secrets in logs, API output or exceptions
- [ ] Public endpoints are rate-limited; tokens stored hashed
- [ ] Webhooks verified on the raw body and idempotent

**Quality**
- [ ] Logic in Actions/Domain, not controllers, Livewire components or jobs
- [ ] No speculative features, unused abstractions or unrequested settings
- [ ] Tests cover failure paths, not just the happy path
- [ ] Tests that need PostgreSQL behaviour run on PostgreSQL
- [ ] README and ROADMAP updated

**Output:** a list of findings sorted by severity (critical, major, minor), each with evidence and
a suggested fix, then a one-line verdict: ready for the next phase, or not.
