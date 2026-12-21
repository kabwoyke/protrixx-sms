# Phase 4B — Assessment engine: 8-4-4 legacy (≈1–2 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: kcse-8-4-4, grading-engine.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

- [x] Exam setup: CATs, mid-term, end-term, mock; weighting; absent/exempt codes
- [x] Marks entry reusing the grid; paper combinations into subject scores
- [x] `kcse-12-point` template; school-configurable boundaries per subject; best-N mean grade rule
- [x] Ranking engine with tie policy (class, stream, form), deviation vs previous exam, subject mean scores
- [x] Legacy archive import: Std 1–8 / KCPE (out of 500) and earlier Form results as read-only history
- [x] Per-school toggles for ranking (default on for 8-4-4, off for CBC)

**Gate:** outputs match human-supplied sample mark sheets exactly; ranking tie cases tested; archive import round-trips.
