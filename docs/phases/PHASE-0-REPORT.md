# Phase 0 report: Foundations and discovery

**Status: Awaiting approval.** Nothing is committed; the owner commits (see Open questions Q20).

## Summary

The Laravel skeleton is now a verified foundation: MySQL-only tests, a quality gate (`composer verify`), an accessible branded app shell in English and Kiswahili, in-house tenant isolation with an isolation harness, a shared grading specification with PHP and TypeScript evaluators, a versioned JSON API with one error shape, a CI workflow, and the architecture decisions on paper.

`composer verify` passes: Pint, Larastan level 8, **170 Pest tests (496 assertions)**, ESLint, `tsc`, **115 Vitest tests**, Vite build. The app was also served over HTTP against local MySQL (home 200, `/api/v1/health` 200, API 404 in the shared error shape).

Three things are **not** proven and are stated plainly below: CI has never run on GitHub, the browser smoke test could not run on this Windows machine, and the UI was never looked at in a real browser.

## What shipped (checklist)

Ticked in `docs/phases/phase-00-foundations-and-discovery.md`:

- Skeleton verified; Pest 4, Larastan (level 8), Infection (installed), Pint, `strict_types`, commitlint, git hooks, `.editorconfig`.
- Livewire 4 + Alpine + Tailwind 4 + Vite app shell, light and dark themes from brand tokens, error pages, automated contrast test, sample Livewire component with a Tenant B test.
- i18n (`lang/en`, `lang/sw`, shared to JS).
- Tenancy spike (ADR-0002) with isolation harness, migration lint, model and source-scan tests, architecture tests.
- `grading-spec/` schema, fixture format, and both evaluators (ADR-0003).
- Sanctum, Scramble and `/api/v1/health`, with API conventions as tests and a committed, test-guarded OpenAPI document.
- Kit and Boost tool list recorded; ADRs 0001 to 0008; glossary; reference-data request list; open questions; backlog.

**Not ticked, with reasons** (annotated in the phase file):

| Item | Why |
|---|---|
| Local services | `.env.example` still has SQLite defaults and Claude Code may not read or edit `.env*` (Q14). Everything else for MySQL is done. |
| Verify Laravel Boost | MCP connected and CLAUDE.md intact, but `application-info` does not exist in Boost 2.11. For the owner to confirm with `/mcp`. |
| Commit kit files | Owner commits. |
| `--no-dev` CI check | Job written; the equivalent `--dry-run` verified locally; not run on GitHub. |
| Horizon, scheduler, redaction | Scheduler, sample job and redaction done. Horizon needs `ext-pcntl`, absent on Windows PHP (Q17). |
| CI (GitHub Actions) | Workflow written and parsed; no remote exists, so it has never run (Q19). |

## Demo script

1. `composer dev` (or `php artisan serve`), open `/`: hero page, six "coming soon" module cards, theme toggle (sun, moon, monitor), EN/SW switch, offline banner when the network drops.
2. `curl -H "Accept: application/json" http://127.0.0.1:8000/api/v1/health` returns `{"status":"ok"}`; `/api/v1/nope` returns `{"error":{"code":"not_found",...,"request_id":...}}`.
3. `composer verify` (about two minutes).
4. `composer openapi` regenerates `docs/openapi.json`; the Pest suite fails if it is stale.
5. `npm run test` runs the 60 shared golden cases through the TypeScript evaluator; `composer test` runs the same cases through PHP.

## Tests and coverage

- 170 Pest tests: unit (redaction, scaled decimals, grading), feature (shell, locale, public-route allowlist, logging, scheduler, API conventions, OpenAPI contract, tenancy), architecture.
- 115 Vitest tests: contrast over every token pair in both themes, theme, i18n, grading.
- **Coverage percentages were not measured** (no coverage driver installed). Grading, ledger and the rest have no floor enforced yet.
- **Mutation score: none.** Infection is installed but not configured; there is not yet enough grading or ledger logic to set a meaningful floor (BACKLOG).

## Tenant-isolation coverage added

- Table: `tenancy_probes` (harness). Global tables are on a reasoned allowlist, including `users` and `personal_access_tokens`.
- 33 isolation tests across models (reads, mass update and delete, cross-tenant create and re-assign), context, jobs (restore, fail closed on missing or deleted tenant), an HTTP route, and a Livewire component (locked property attack, state replay under another tenant).
- Migration lint over the real schema (NOT NULL `tenant_id`, tenant-leading index, foreign key), model-to-table trait check, and a source scan banning raw SQL and scope bypass (checked against a deliberate violation).
- **Gap:** no HTTP tenant resolver yet (Phase 1; must precede route-model binding).

## Boost

- Tools exposed: `browser-logs`, `database-connections`, `database-query`, `database-schema`, `get-absolute-url`, `last-error`, `read-log-entries`, `record-rule`, `search-docs`. No `application-info`, no tinker. CLAUDE.md corrected.
- **Misbehaviour:** `boost:update --discover` wiped `CLAUDE.md` sections 2 to 8 once, because a prose mention of its literal block tag was read as the block start. Restored, reworded, and the warning is in the file. `boost:update --no-discover` is deterministic (two runs identical), which is why CI can diff it.
- `.ai/` changes: no-paid-services bullet, logging guideline (`PrivacyTap`, no SaaS tracker), grading-engine skill (fixture format, decimal strings).

## Deviations from plan

- **No Sentry** (owner rule). **No Horizon locally** (Windows). **In-house tenancy** instead of `stancl/tenancy` (ADR-0002). **ULID ids**, including `users`, changed in the skeleton's migration now to avoid a Phase 1 rewrite.
- Playwright added as a dev dependency (needed by the already-installed Pest browser plugin).
- Sanctum hardened beyond defaults: tokens expire after 30 days, `ptx_` prefix, SPA cookie route off.

## Tech debt

See `docs/BACKLOG.md`. Notably: harness removal in Phase 1, listener and notification tenant restore, Infection config, readiness health check.

## Open questions

`docs/OPEN-QUESTIONS.md` (Q1 to Q22). Needing action **before approval**: Q14 (`.env.example`), Q15 (delete `database/database.sqlite`), Q19 (push to a remote and read the first CI run), Q20 (baseline commit, `npm run hooks:install`).

## Risks for Phase 1

- Tenant resolution ordering (route-model binding) is the easiest place to reintroduce a leak.
- The CI workflow and browser smoke are unverified; fix any red on first run before building on them.
- Metered providers (SMS, M-Pesa, email) conflict with the no-paid-services rule; decide before Phases 6 and 7.
- Swahili strings are an unreviewed draft.

## Gate checklist result

| Gate item | Result |
|---|---|
| Boost MCP connected and verified in Claude Code | **Partly.** Tool calls answered throughout; `/mcp` is a UI command the owner should confirm. |
| Production install excludes Boost | **Verified locally** (`composer install --no-dev --dry-run` removes Boost, Pest, Larastan, Infection, Scramble). CI job written, not run. |
| `composer dev` boots everything against local MySQL | **Partly.** `php artisan serve` verified over HTTP; `composer dev` (which also runs the queue worker and Vite) was not run end to end. |
| CI green on a clean clone | **Not verified.** No remote; workflow never run. |
| Isolation harness proves Tenant B cannot read Tenant A through models, jobs or routes | **Passed** (33 tests, plus lint and scan). Livewire also covered. |
| Contrast test passes for all brand tokens | **Passed.** |
| ADRs written | **Passed.** 0001 to 0003, 0005, 0007 written; 0004, 0006, 0008 are drafts as the phase allows. |
| Reference-data request list handed to the owner | **Passed.** `docs/reference/README.md`. |

**Recommendation:** approve once Q14, Q19 and Q20 are done (a CI run on GitHub is the only gate item that can still turn up surprises). Phase 1 does not start until you write `Approve Phase 0`.
