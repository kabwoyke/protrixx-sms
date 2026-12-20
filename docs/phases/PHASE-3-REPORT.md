# Phase 3 report: Academic structure

**Status: approved by the owner on 2026-12-20 with the gate not fully met** (see "Gate checklist result"): no curriculum designs were supplied, so the catalogue holds stubs. The catalogue accuracy check stays open (Q37).

## Summary
Schools can now keep their subjects, record senior school and Form 3–4 subject choices, say who teaches what, build a clash-free timetable, keep a school calendar, and teachers see their day on the home screen. Rollover and import commit, debt from Phase 2, now run in the background.

## What shipped
All seven checklist items are ticked, plus the background jobs.

- **Background operations.** `bulk_operations` and a queued job that runs as the person who asked, so abilities are checked again. One unfinished run of a kind per school.
- **Curriculum catalogue** shared by all schools, loaded by `php artisan curriculum:load` (ADR-0012). Each school has its own subject list on top.
- **Pathways and choices.** Offered pathways, combinations, learner choices with history; Form 3–4 choices with optional school minimum and maximum (on the Settings page). Included in data export, erasure and import rollback.
- **Allocation and workload**, with option blocks for subjects taught at the same time.
- **Timetable.** Periods per term, rooms, drag or click to place, teacher/class/room clashes rejected by validation and by unique keys, A4 PDF for a class, teacher or room.
- **Calendar.** Term opening and closing days, holidays, half term, exam windows, events, CSV import with a check before writing.
- **Teacher home:** today's lessons, subjects this year, class-teacher classes.

New abilities: `curriculum:view`, `curriculum:manage`, `selections:manage`, `allocations:manage`, `timetable:view`, `timetable:manage`, `calendar:view`, `calendar:manage`. They reach newly set-up schools only; locally run `php artisan migrate:fresh --seed`.

## Demo script
1. `php artisan migrate:fresh --seed`, then `composer dev` (it runs the queue worker that background jobs need).
2. Sign in to `demo-primary` as `principal@gmail.com` / `123456`.
3. **Subjects:** four STUB subjects per level group; open one to see strands and outcomes.
4. **Teaching:** pick a year and class, change a teacher, look at the workload view.
5. **Timetable:** pick PP1. Drag a subject, or click it and then a time. Try putting the same teacher in two classes at once in another class. Print the PDF.
6. **Calendar:** add an entry, then import a CSV from the blank template.
7. Sign in as `class-teacher@gmail.com` to see the teacher home. Lessons show only on a weekday inside a term; outside term dates it says no term is running.
8. Pathways and subject choice need a senior school or Form 3–4 class: use `demo-secondary` (finish set-up, add senior subjects and a class).

## Tests and coverage
`composer verify` passes: 866 PHP tests (4,509 assertions), 136 Vitest tests, Pint, Larastan, ESLint, TypeScript and the build. New tests are under `tests/Feature/{Curriculum,Timetable,Calendar,Classes,Dev}`.

Coverage percentages and mutation testing were not measured; grading and ledger code do not exist yet.

## Tenant-isolation coverage added
- Tables with `tenant_id` and composite foreign keys: bulk_operations, subjects, offered_pathways, subject_combinations, combination_subjects, subject_selections, selection_subjects, subject_allocations, rooms, periods, timetable_lessons, calendar_events.
- Global tables, listed with reasons in `MigrationLintTest`: the four `catalogue_*` tables.
- New routes are picked up by the isolation suite; `{term}` and `{room}` were added to it. The queued job carries its school and is tested.

## Boost and `.ai/`
The `laravel-boost` MCP server did not connect, so APIs were checked against installed package source. Added the `academic-structure` skill and a note on background work in `learner-records`; ran `boost:update`.

## Deviations from plan
- A calendar view ability was added (`calendar:view`, all staff roles) so every route has a permission.
- Subject choice limits and the days taught are settings with defaults of no limit and Monday to Friday.
- There are no "opening" or "closing" calendar entries: those dates are the terms' own.

## Tech debt
- The drag-and-drop editor has not been tried in a real browser; its actions are tested, the dragging is not.
- Periods cannot be edited on screen, only removed and added.
- One school day per term for every level group.
- Allocations and lessons are not copied to a new year.
- A lost queue worker leaves a background run marked unfinished for 15 minutes before it can be started again.
- A rollover of 2,000 learners takes about a minute in the background.

## Open questions
Q36 (may subject teachers see the learners they teach? needed for Phase 4A) and Q37 (curriculum designs). Elective blocks were an assumption in the plan: confirm they match how your schools split classes.

## Risks for the next phase
- Phase 4A assesses against strands and outcomes. With stubs, its screens can be built but not judged for content.
- Real KICD designs may not fit the file format; only the loader should need to change.
- Mark entry depends on the answer to Q36.

## Gate checklist result
| Gate item | Result |
|---|---|
| Catalogue loads from supplied references with no hardcoded curriculum content | **Partly.** No curriculum content is in code and real files take precedence, but none were supplied: tested with fixtures and stubs only |
| Timetable rejects all clash types in tests | **Met** (`tests/Feature/Timetable/TimetableTest.php`) |
| Human confirms catalogue accuracy for at least one level band | **Not met.** Needs KICD designs in `docs/reference/kicd/` and your check |
