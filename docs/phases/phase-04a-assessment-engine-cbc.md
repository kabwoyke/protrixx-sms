# Phase 4A — Assessment engine: CBC (≈3–4 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: cbc-assessment, grading-engine, offline-islands, tenancy-testing.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [ ] Finalise the `grading-spec/` JSON schema (levels/marks, bands, points, rounding, aggregation, weighting) and golden fixtures for templates `cbc-4-level` and `cbc-8-level-kjsea` (values from the cbc-assessment skill, flagged verify): boundary values, rounding edges, weighting sums
- [ ] PHP evaluator in `app/Domain/Assessment/Grading` (authoritative, pure) and TypeScript evaluator in `resources/js/lib/grading` (offline preview, advisory); both pass the same fixtures and CI fails on divergence; property-style tests (monotonic bands, no gaps or overlaps, deterministic rounding); Infection mutation score floor
- [ ] Assessment definitions: formative (rubric per sub-strand), summative (opener, mid-term, end-term), projects/practicals, portfolio; linked to term and class
- [ ] Mark/level entry grid built as an Alpine.js + Dexie offline island in a Livewire page: raw marks → level, or direct level; draft/submit/lock/unlock-with-reason; keyboard and paste support; autosave; offline queue with idempotency keys via `/api/v1/sync/*`; the server recomputes every level on save and sync
- [ ] Core competencies, values and PCIs ratings; teacher comment bank (en/sw)
- [ ] Cumulative learner progress across years (Grade 4–9 SBA feeding the KJSEA weighting template)
- [ ] KPSEA (Grade 6) and KJSEA (Grade 9) result records: manual entry and import
- [ ] Scheme management UI: clone a template, tune, publish a new version; reports pin the version used

**Gate:** PHP and TS evaluators agree on every fixture; engine ≥ 95% coverage with mutation floor met; a published scheme change does not alter any existing report; grid usable offline for a full class of 50; human validates grading outputs on sample KJSEA sheets.
