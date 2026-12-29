---
name: start-phase
description: Start a phase from docs/ROADMAP.md with a plan for approval. Run as /start-phase <number>.
disable-model-invocation: true
---

# Start roadmap phase $ARGUMENTS

1. Read `CLAUDE.md`, the README sections this phase touches, and Phase $ARGUMENTS in `docs/ROADMAP.md`.
2. Check the previous phase is ticked as done. If not, stop and tell me what is missing.
3. Load every skill listed under **Skills** for this phase.
4. Look at the existing code this phase builds on (models, actions, migrations). Use Laravel Boost
   tools to check the schema and the Laravel 13 docs.
5. Write the plan:
   - assumptions and open questions (ask them now, not later)
   - files to create or change
   - tasks in order, each with `→ verify:` and the test or command that proves it
   - anything in the roadmap you think is wrong or more complex than needed
6. **Stop and wait for my approval.** Do not write code yet.

After approval: build task by task, run tests + Pint + Larastan after each task, commit each task,
tick the roadmap checkboxes, then give the checkpoint report described in `CLAUDE.md`.
