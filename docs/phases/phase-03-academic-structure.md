# Phase 3 — Academic structure (≈2–3 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: cbc-assessment, kcse-8-4-4.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Curriculum catalogue: Curriculum (CBC, 8-4-4) → level band → learning area/subject → strand → sub-strand → learning outcomes; seed loader reading `docs/reference/` (stubs flagged if missing); tenant-level custom subjects
- [ ] Senior school: pathways, subject combinations, school pathway offering (triple/double), learner selection with change history
- [ ] 8-4-4 subject groupings and Form 3–4 subject selection
- [ ] Subject allocation to class/stream; teacher assignment; workload view
- [ ] Timetable: period configuration, drag-and-drop editor, clash detection (teacher, class, room), printable views (class, teacher, room); auto-generator is stretch
- [ ] School calendar: terms, holidays, events, exam windows, opening/closing dates; template import
- [ ] Teacher dashboards: my classes and subjects

**Gate:** catalogue loads from supplied references with no hardcoded curriculum content; timetable rejects all clash types in tests; human confirms catalogue accuracy for at least one level band.
