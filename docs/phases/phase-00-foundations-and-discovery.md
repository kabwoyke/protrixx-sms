# Phase 0 — Foundations and discovery (≈1–2 weeks)

> Read CLAUDE.md §3 (how to work) first. Skills to load for this phase: tenancy-testing, grading-engine (scaffold only), brand tokens guideline.
> Boost: use `search-docs` before using any framework or package API; run `php artisan boost:update --discover` after installing packages; if this phase introduces a reusable pattern, add or adjust `.ai/` in the same PR and mention it in the phase report.

## Human pre-flight (done by a person before the first Claude Code session)

```
composer create-project laravel/laravel protrixx-sms
cd protrixx-sms
git init && git add -A && git commit -m "chore: laravel skeleton"
# copy the kit into this folder, keeping paths: CLAUDE.md, PLAN.md, .ai/, .claude/, docs/
composer require livewire/livewire
# edit .env: MySQL (not the default SQLite), then confirm `php artisan migrate` works
composer require laravel/boost --dev
php artisan boost:install        # choose Claude Code; enable guidelines, skills and MCP
git add -A && git commit -m "chore: add Protrixx AI kit and Laravel Boost"
```

Install packages before `boost:install` so Boost generates guidelines for them (Livewire, Pest, Pint and so on); anything added later is picked up with `php artisan boost:update --discover`. Copy the kit **before** running `boost:install` so Boost appends its block to our `CLAUDE.md` rather than creating its own.

- [x] Verify the human-created skeleton (see pre-flight above): PHP and Laravel versions via Boost `application-info`, app boots, `.env` points to MySQL. Then add `declare(strict_types=1)` conventions; install Pest 4 (replacing PHPUnit tests), Larastan and Infection if missing; keep Pint; add git hooks, commitlint and `.editorconfig`. Run `php artisan boost:update --discover` after each package install
- [ ] Local services: Local MySQL 8.4 (no Sail or Docker; record in ADR-0001). Dev uses the `database` queue/cache drivers, the `log` mailer and local disk storage; Redis, S3 and real mail are exercised in CI and staging. The skeleton's default database is likely SQLite: switch `.env` and `.env.example` to MySQL, remove the SQLite file, and make sure tests run on MySQL. Add the CI MySQL service; every command in CLAUDE.md §6 must work
- [ ] **Verify Laravel Boost** &mdash; STATUS: MCP connected (tool calls answered), CLAUDE.md hand-written content intact; `application-info` does NOT exist in Boost 2.11 (versions read from composer instead). Left unticked for the human to confirm with `/mcp`: (installed by the human in pre-flight): the hand-written content of `CLAUDE.md` outside Boost's block is intact, the `laravel-boost` MCP server connects in Claude Code (`/mcp`), and `application-info` works. If Boost is not installed yet, stop and ask the human to run the pre-flight steps
- [x] Confirm the kit's `.ai/guidelines/`, `.ai/skills/` and `.claude/settings.json` are in the repo; run `php artisan boost:update`; confirm the guidelines appear inside Boost's block and the skills are installed for Claude Code
- [ ] Commit `CLAUDE.md`, `.mcp.json`, `boost.json` and `.ai/` (not gitignored, see CLAUDE.md §2); add `@php artisan boost:update --ansi` to composer `post-update-cmd`; CI runs `boost:update --no-discover` and fails if it leaves a diff (if the output is deterministic)
- [ ] &mdash; STATUS: `production-install` job written and the equivalent `composer install --no-dev --dry-run` verified locally; not yet run on GitHub: CI check that `composer install --no-dev` produces an install without `laravel/boost`
- [x] Record the MCP tools Boost actually exposes in ADR-0001 and correct CLAUDE.md §2 if names differ from what it lists
- [x] Livewire + Alpine.js + Tailwind + Vite; Blade component base (Flux UI free components or in-house, per ADR-0001); app shell with `wire:navigate`; error pages; light/dark theme from the brand tokens in `.ai/guidelines/06-brand-and-ux.md` into `resources/css/tokens.css`; automated contrast test; one sample Livewire component with a `Livewire::test()` tenant-isolation test
- [x] i18n: `lang/en`, `lang/sw`, shared to JS
- [ ] Horizon and scheduler with a sample job; ~~Sentry~~ (dropped: no paid services rule); Monolog redaction processor with tests. Status: scheduler, sample job and redaction are done; Horizon is pending a decision (needs Redis and `ext-pcntl`, not available on the Windows dev PHP). Pulse is not a Phase 0 item: deferred (dry-run shows laravel/pulse v1.12.0 resolves with Laravel 13)
- [x] **Tenancy spike:** `BelongsToTenant`, `TenantAware`, migration-lint test, Pest arch tests, and a cross-tenant isolation harness on one sample table; compare `stancl/tenancy` single-DB mode with an in-house trait and record the decision in ADR-0002
- [x] `grading-spec/`: JSON schema and golden-fixture format; PHP (Pest) and TS (Vitest) runners both read it (no rules yet)
- [x] Sanctum, Scramble (OpenAPI) and `/api/v1/health`; API test conventions
- [ ] CI (GitHub Actions) &mdash; STATUS: `.github/workflows/ci.yml` written (5 jobs), YAML parsed, and each command verified locally; NOT run on GitHub (no remote yet), and the browser smoke could not run on this Windows PHP (Pest browser plugin cannot start Playwright here), so it is unverified until the first CI run: Pint, Larastan, Pest on MySQL, Vitest, Pest browser smoke, build, migration check, `composer audit`, `npm audit`, secret scan
- [x] ADRs: 0001 versions and packages (Livewire, Flux vs in-house components, Filament for the admin console), 0002 multi-tenancy without RLS and ID strategy, 0003 grading as data with dual implementations, 0004 payments model, 0005 offline strategy, 0006 hosting and deployment (draft, pending human decision), 0007 PDF generation, 0008 mobile approach (draft, decided in Phase 10)
- [x] `docs/GLOSSARY.md` (Kenyan education and finance terms); `docs/reference/README.md` listing human-supplied inputs (KICD designs, sample CBC and 8-4-4 report forms, fee structure examples, calendars, KCSE/KJSEA grading circulars, sample NEMIS exports, **brand logos and font**)
- [x] `docs/OPEN-QUESTIONS.md` seeded from PLAN §11 and §12

**Gate:** Boost MCP connected and verified in Claude Code; a production install excludes Boost; `composer dev` boots everything against local MySQL; CI green on a clean clone; isolation harness proves Tenant B cannot read Tenant A rows through models, jobs or routes; contrast test passes for all brand tokens; ADRs written; reference-data request list handed to the human.
