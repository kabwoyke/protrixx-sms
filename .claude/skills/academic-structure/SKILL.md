---
name: academic-structure
description: How the curriculum catalogue, school subjects, pathways and subject choices, allocations, timetable and school calendar work in Protrixx SMS. Use when building anything that reads or changes subjects, strands, who teaches what, lessons, periods, rooms, term dates or events.
---

# Academic structure

## Catalogue and school subjects

- The catalogue (`catalogue_*`) is global reference data with no `tenant_id`, written only by `php artisan curriculum:load` (ADR-0012). Never add curriculum content in code; stubs are named `STUB …` and flagged `is_stub`.
- Everything a school does points at its own `subjects`, never at the catalogue. Subjects are switched off, never deleted.
- A subject belongs to one level band (`config('kenya.levels')`); a class takes subjects of its level's band only.

## Choices and allocation

- A subject choice is never edited: `ChooseSubjects` ends the current one and starts another. It holds a free-text reason about a child, masked in the audit trail, and is covered by export, erasure and import rollback.
- `SaveClassAllocations` is the only writer of allocations. Teachers come from `Curriculum\Teachers` (active members with `dashboard:teaching`).
- Teachers do not see learners because they teach them (OPEN-QUESTIONS Q36). Do not widen `VisibleLearners` without an answer.

## Timetable

- Write lessons only through `Timetable\Actions\PlaceLesson`. The lesson copies class, teacher and block from its allocation so unique keys can reject clashes; `SyncAllocationLessons` keeps the copies right.
- Lessons of one option block may share a class slot. Anything else sharing a class, teacher or room is a clash.
- Periods belong to a term and never overlap. The days taught are the `academics.timetable_days` setting.

## Calendar

- Opening and closing days are the terms' own dates; `calendar_events` holds everything else. Imports are dry-run first.
- A holiday or half term hides lessons on the teacher's home screen.
