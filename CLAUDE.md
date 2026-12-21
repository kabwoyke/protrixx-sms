# CLAUDE.md — Protrixx SMS

Multi-tenant school management system for Kenyan primary and secondary schools (CBC primary, 8-4-4 legacy), built by Protrixx Tech Solutions with Laravel, Livewire and MySQL, and developed with **Laravel Boost**.

Strategy, architecture rationale, risks and open decisions: `PLAN.md`. This file is the operating manual. It is deliberately short. Always-on rules live in `.ai/guidelines/`, deep knowledge lives in `.ai/skills/` (loaded only when relevant), and each phase's checklist lives in `docs/phases/`.

---

## 1. Where things live

| What | Where | Loaded |
|---|---|---|
| This manual, current phase, status tracker | `CLAUDE.md` (hand-written, outside Boost's block) | Always |
| Always-on project rules | `.ai/guidelines/*.md`, compiled by Boost into its block at the bottom of this file | Always |
| Deep domain and technique knowledge | `.ai/skills/<name>/SKILL.md`, installed by Boost for Claude Code | When relevant |
| Phase checklists and gates | `docs/phases/phase-NN-*.md` | Current phase only (imported in §4) |
| Strategy, architecture, risks | `PLAN.md` | Read at the start of each phase |
| Laravel and package documentation | Boost `search-docs` tool | On demand |

**Source-of-truth rule:** never edit inside Boost's generated guidelines block at the bottom of this file, and never edit generated skill copies. Edit `.ai/guidelines/*` or `.ai/skills/*`, then run `php artisan boost:update`. Boost preserves everything outside its block. Do not write Boost's literal block tag name in prose anywhere in this file: the updater matches it and would overwrite everything after it (this happened once, on 2026-12-18).

---

## 2. Working with Laravel Boost

**One-time setup (human pre-flight, verified in Phase 0):** the human creates the project with `composer create-project laravel/laravel protrixx-sms`, copies this kit into it, installs Livewire, then runs:

```
composer require laravel/boost --dev
php artisan boost:install        # choose Claude Code; enable guidelines, skills and MCP
```

The full pre-flight list is at the top of `docs/phases/phase-00-foundations-and-discovery.md`. Do not create the Laravel project yourself.

- Commit `CLAUDE.md`, `.mcp.json`, `boost.json`, `.ai/` and `.claude/settings.json`. Boost's documentation suggests gitignoring generated files, but we do not: this `CLAUDE.md` holds hand-written content, and committing keeps every developer and cloud session on identical instructions.
- Add `@php artisan boost:update --ansi` to composer's `post-update-cmd`. In CI use `boost:update --no-discover`.
- The project runs on local services (no Sail, no Docker). `.mcp.json` launches `boost:mcp` with plain `php artisan`.

**Every session:**

1. Confirm the `laravel-boost` MCP server is connected (`/mcp`). If it is not, say so, fall back to `php artisan` commands and the docs, and **do not guess APIs**.
2. Establish versions first. Boost 2.11 in this setup does **not** expose `application-info`: use `php artisan --version`, `composer show --direct`, `package.json` and `database-connections` instead. Version-sensitive code (Livewire, Pest, Tailwind, Filament) must match what they report.
3. Before writing code that uses Laravel, Livewire, Pest, Pint, Tailwind, Filament or any package Boost documents: call `search-docs` with several short, specific queries. Do not rely on memory for APIs.
4. Before writing migrations, models or queries: call `database-schema`. Before adding routes or components: check existing routes (a routes tool, if exposed) to avoid duplicates.
5. Debugging: `last-error`, `read-log-entries` and `browser-logs` first, then reproduce with a failing Pest test, then fix.
6. `database-query` (and `php artisan tinker`, since Boost exposes no tinker tool in this setup): local database with fake data only, read-only queries, and only inside tenant context (`Tenancy::run()` or `php artisan tenant:tinker`). Raw queries ignore tenant global scopes. Never touch real learner data.
7. Do **not** call `record-rule` (it writes project rules into `.ai/rules`) without human approval. Propose the rule in chat. Rules enter the project only through a reviewed change to `.ai/`.
8. After installing a package: `php artisan boost:update --discover`. After introducing a reusable pattern: add or adjust a guideline or skill in `.ai/` in the same change, run `boost:update`, and mention it in the phase report.
9. Boost is a `--dev` dependency. Never run its MCP server or tinker against staging or production. A production install (`composer install --no-dev`) must not contain it; CI checks this.

Tools exposed in this setup (Boost 2.11, checked 2026-12-18): `browser-logs`, `database-connections`, `database-query`, `database-schema`, `get-absolute-url`, `last-error`, `read-log-entries`, `record-rule`, `search-docs`. Tool names and availability change between Boost versions. At the start of Phase 0, list the tools Boost actually exposes, record them in ADR-0001, and correct this section if it differs.

---

## 3. How to work (phase protocol)

1. Read this file, then the sections of `PLAN.md` the current phase touches, then the current phase file (§4).
2. Work **only on the current phase**. Never start the next phase until the human writes `Approve Phase N` in chat. Finishing a phase means stopping and reporting.
3. At the start of a phase: enter plan mode, turn the phase checklist into an ordered task plan with risks, and wait for approval of the plan.
4. Before each task, load the relevant skills named at the top of the phase file, and use Boost (`search-docs`, `database-schema`, plus version checks per §2) as in §2.
5. Work one task at a time: small commits (Conventional Commits, e.g. `feat(fees): ...`), tests written with the code, then `composer verify` must pass before you tick the checkbox in the phase file.
6. At the gate: run the gate checklist, write `docs/phases/PHASE-N-REPORT.md` from `docs/phases/_REPORT-TEMPLATE.md`, set the tracker (§5) to `Awaiting approval`, then stop and summarise in chat.
7. When the human approves: set the phase to `Approved`, set the next phase to `Current`, and update the import in §4.
8. If something is ambiguous, a Kenyan fact is missing, or a decision is irreversible: **ask**. Log unanswered items in `docs/OPEN-QUESTIONS.md` and continue with the safest assumption, labelled clearly.
9. Prefer existing patterns. Significant new dependencies or architecture changes need a short ADR in `docs/adr/`. Out-of-phase ideas go in `docs/BACKLOG.md`.

---

## 4. Current phase

@docs/phases/phase-05-reports-and-analytics.md

(Change this import only when a phase is approved, as in §3 step 7.)

---

## 5. Status tracker

| Phase | Name | Status |
|---|---|---|
| 0 | Foundations and discovery | **Approved** |
| 1 | Platform core | **Approved** |
| 2 | Student information system | **Approved** |
| 3 | Academic structure | **Approved** |
| 4A | Assessment engine: CBC | **Approved** |
| 4B | Assessment engine: 8-4-4 legacy | **Approved** |
| 5 | Reports and analytics | **Awaiting approval** |
| 6 | Fees and M-Pesa | Not started |
| 7 | Communication and attendance (**MVP gate**) | Not started |
| 8 | Portals and offline hardening | Not started |
| 9 | Operations modules | Not started |
| 10 | Mobile approach (PWA polish or native app) | Not started |
| 11 | Integrations, security, compliance | Not started |
| 12 | Commercial launch | Not started |

Statuses: `Not started` → `Current` → `Awaiting approval` → `Approved`. Phase files: `docs/phases/phase-NN-*.md`.

---

## 6. Commands

```
composer install && npm ci          install
                                    local MySQL 8.4 must be running (no Sail or Docker)
php artisan migrate --seed          (migrate:fresh --seed resets dev data)
composer dev                        serve + horizon + vite
composer test                       Pest: unit, feature, arch, isolation (real MySQL, never SQLite)
npm run test                        Vitest (TS grading evaluator, offline sync, contrast test)
composer test:browser               Pest browser tests (end-to-end)
composer test:mutation              mutation testing of the grading engine (needs Xdebug)
composer lint | composer analyse    Pint | Larastan
npm run lint | typecheck | build
composer verify                     pint --test + larastan + pest + npm lint/typecheck/vitest/build
                                    (MUST pass before ticking a task)
php artisan boost:update            refresh Boost guidelines and skills (--discover after new packages)
```

Run PHP and Artisan commands directly (no Sail or Docker). If a command above does not exist yet, create it in Phase 0 and keep these names stable.

---

## 7. Skills index (load before working in the area)

| Skill | Load when |
|---|---|
| `cbc-assessment` | CBC levels, SBA, KPSEA/KJSEA, competencies, CBC report content |
| `kcse-8-4-4` | Legacy exams, KCSE grading, mean grade, ranking, archive import |
| `grading-engine` | Any change to schemes, fixtures, or the PHP or TypeScript evaluators |
| `fees-and-ledger` | Fee structures, invoices, payments, allocations, anything that changes a balance |
| `mpesa-daraja` | C2B, STK Push, callbacks, reconciliation, suspense queue |
| `tenancy-testing` | Any new table, model, route, job, component or endpoint |
| `offline-islands` | Mark-entry grid, attendance register, sync API, service worker |
| `report-cards-pdf` | Report cards, receipts, statements, ID cards, batch PDFs, analytics on reports |
| `data-protection-kenya` | Consent, photos, health or discipline data, exports, retention, breach handling |
| `sms-notifications` | SMS, email, in-app notices, SMS credits, automated notifications |
| `academic-structure` | Subjects, curriculum catalogue, pathways and subject choices, teaching allocation, timetable, school calendar |
| `learner-records` | Showing, exporting, printing, importing, moving or deleting learner data; new tables hanging off a learner |
| `auth-rbac-audit` | New abilities, roles, audited actions, settings, feature flags, menu items, or anything a support session must not do |

---

## 8. Definition of Done and never-do

**Done (per task):**
- [ ] Behaviour matches the phase checklist item
- [ ] Tests added: unit, feature and `Livewire::test()` as relevant, plus tenant-isolation and permission tests
- [ ] `composer verify` passes
- [ ] No PII in logs; i18n keys added (en and sw)
- [ ] Migration reviewed (expand/contract, `tenant_id`, tenant-leading indexes, composite foreign keys)
- [ ] New reusable pattern recorded in `.ai/` and `boost:update` run
- [ ] Checkbox ticked in the phase file

**Never:**
- Hardcode grading scales, boundaries, fee amounts, term dates, subject lists or statutory rates
- Bypass tenant scoping or add a tenant table without `tenant_id` and isolation tests
- Use floats for money
- Send real SMS or call live M-Pesa from dev or test; commit secrets; log PII
- Present invented curriculum content as real
- Use `record-rule`, tinker or `database-query` against anything but local fake data (see §2)
- Run destructive commands on shared environments or force-push `main`
- Start the next phase without `Approve Phase N`

**Kick-off prompt (human):** *Read CLAUDE.md and PLAN.md. Begin Phase 0: enter plan mode, give me the task plan, and wait for my approval before writing code.*

---

===

<laravel-boost-guidelines>
=== .ai/01-project-overview rules ===

# Protrixx SMS: project overview

- Multi-tenant SaaS school management system for Kenyan primary and secondary schools, built by Protrixx Tech Solutions. CBC/CBE is the primary curriculum. 8-4-4 is a lean legacy mode (the last KCSE is in 2027) plus historical archive import.
- Stack: Laravel, Livewire with Alpine.js, Tailwind, MySQL 8.4, Redis with Horizon, Browsershot for PDFs, Africa's Talking for SMS, Safaricom Daraja for M-Pesa. Do not use React, Vue or Inertia.
- No paid services or paid libraries. Every package must be free and open source and work without a paid plan or account (owner rule, 2026-12-18). Use built-in or self-hostable tools (Laravel logging, Pulse, Telescope locally) instead of SaaS such as Sentry. Metered providers the product needs (SMS, M-Pesa) are an open decision: raise them with the human before Phases 6 and 7 and never add one silently.
- Modular monolith: `app/Domain/<Module>` (Actions, DTOs, Models, Policies, Events, Jobs), `app/Livewire/<Module>`, `app/Http/Controllers/Api/V1`. Modules call each other only through public Actions, DTOs and events; Pest architecture tests enforce this.
- Work is organised in phases (see CLAUDE.md and `docs/phases/`). Never build ahead of the current phase. Out-of-phase ideas go in `docs/BACKLOG.md`.
- Never invent curriculum, grading, legal or statutory data. Read it from `docs/reference/` or versioned configuration. If it is missing, create a stub marked `STUB`, log it in `docs/OPEN-QUESTIONS.md`, and continue.
- Deep knowledge lives in skills (cbc-assessment, kcse-8-4-4, grading-engine, fees-and-ledger, mpesa-daraja, tenancy-testing, offline-islands, report-cards-pdf, data-protection-kenya, sms-notifications). Load the relevant skill before working in that area.

=== .ai/02-tenancy-and-privacy rules ===

# Tenancy and children's data (non-negotiable)

MySQL has no row-level security, so the application enforces tenant isolation in layers.

- Every tenant-owned table has `tenant_id NOT NULL`. Every tenant-scoped unique key or index leads with `tenant_id`, for example `UNIQUE(tenant_id, admission_no)`.
- Every tenant-owned Eloquent model uses the `BelongsToTenant` trait (global scope plus automatic `tenant_id` on create).
- `withoutGlobalScopes()`, `DB::table()`, `DB::raw()` and raw SQL on tenant tables are forbidden outside `app/Support/Tenancy` and reviewed repositories. Architecture tests and a PHPStan rule fail the build otherwise.
- Use composite foreign keys `(tenant_id, id)` where practical.
- Jobs, listeners, notifications, scheduled commands and Artisan commands carry the tenant id and restore context with the `TenantAware` trait.
- Cache keys, file paths, queue payloads and search indexes are tenant-prefixed.
- A new table, model, route or Livewire component is not done until it is covered by the tenant-isolation suite (see the tenancy-testing skill).
- Super-admin and impersonation actions are always audit-logged.

Children's data (Kenya Data Protection Act 2019): schools are data controllers, Protrixx is the processor.

- Learner photos are consent-gated. No valid, unwithdrawn consent means no display, export or sending. Default is no consent.
- Health, discipline and counselling data need separate permissions, encryption and access logging.
- Parents see only their own children; learners see only themselves. Test every portal endpoint for IDOR.
- Never log PII, tokens, phone numbers, M-Pesa personal fields or learner data. Redaction is central and tested.
- Never put real learner data in a development database. Seed data uses fake Kenyan-style names and `+2547000000xx` numbers only.

=== .ai/03-data-money-time rules ===

# Data, money, time and MySQL conventions

- Primary keys: UUIDv7 or ULID via `HasUuids` or `HasUlids` (ADR-0002). Never expose auto-increment ids.
- App timezone is UTC. Display in `Africa/Nairobi` through one presenter or `Clock` helper. Calendar dates and dates of birth are `DATE`. Use `CarbonImmutable`.
- Money is BIGINT minor units (KES cents) behind a `Money` value object (`brick/money`). Never floats.
- Ledger tables are append-only: MySQL triggers reject UPDATE and DELETE, and the app only inserts. Corrections are reversing entries. Balance-changing work runs in a transaction with `lockForUpdate()` on the account row. Idempotency keys are `UNIQUE(tenant_id, idempotency_key)`.
- MySQL: InnoDB, utf8mb4, strict `sql_mode`. JSON columns for grading schemes and settings, with generated columns for anything queried. Tests run on real MySQL (local MySQL and CI), never SQLite.
- Phone numbers: normalise to E.164 (`+2547XXXXXXXX`; accept `07...`, `01...`, `2547...`) through one shared helper wrapping `propaganistas/laravel-phone`.
- Soft deletes for people and finance records. Hard delete only through the data-subject erasure tool.
- Migrations: expand/contract. No destructive migration without a documented backfill and rollback. Check table-lock impact on large tables. Review every migration for indexes, `tenant_id` and composite foreign keys. `down()` must work in dev.
- Grading scales, boundaries, fee amounts, term dates, subject lists and statutory rates are data, never constants.

=== .ai/04-code-structure-and-quality rules ===

# Code structure and quality

- Controllers and Livewire components are thin: validate (FormRequest or Livewire rules), authorize, call a single-purpose Action class in the domain folder, return or render. No business logic in controllers, components, Blade or model accessors.
- Authorization: Policies plus spatie/laravel-permission (team = school). Every route has permission middleware or appears on an explicit allowlist of public routes checked by a test.
- API: `/api/v1`, API Resources, a consistent error JSON shape with stable machine-readable codes, cursor pagination, and idempotency-key middleware on unsafe endpoints used by offline clients and webhooks. OpenAPI is generated by Scramble and diffed in CI.
- Use `declare(strict_types=1)` in every PHP file. Larastan at level 8 or higher. Pint for formatting. Call `Model::preventLazyLoading()` outside production so N+1 queries fail tests.
- Tests are written with the code: unit tests for logic, feature and `Livewire::test()` tests on real MySQL, Pest browser tests for critical journeys, Vitest for the small JS modules.
- Coverage floors: grading at least 95%, auth, permissions and ledger at least 90%, everything else at least 70%. Mutation testing (`composer test:mutation`, Pest) guards the grading evaluator; the ledger joins it in Phase 6.
- No `dd`, `dump`, `ray` or `console.log` in committed code. TypeScript `any` needs a justification comment.
- Logging: structured JSON with request id and tenant id, central redaction (`App\Support\Logging\PrivacyTap`, which every application log channel uses). No SaaS error tracker: errors go to the structured logs and Laravel Pulse. Telescope is local only.
- Dev safety: dev and test never send real SMS or call live M-Pesa. Providers are bound by environment, and production drivers throw outside production. Use `Http::preventStrayRequests()`, `Mail::fake()` and `Queue::fake()` in tests. Secrets only via environment. Never commit `.env`.

=== .ai/05-livewire-rules rules ===

# Livewire rules for this project

Livewire plus Alpine.js and Tailwind is the only front-end stack. JavaScript stays framework-free (TypeScript modules and Alpine). Use Boost `search-docs` for the installed Livewire version's API before writing components.

- Components are thin: validate, authorize, call a domain Action, render.
- Authorize in `mount` and in every public action method. Any client can call any public method.
- Public properties are client-tamperable. Mark identifiers with the `Locked` attribute, re-fetch models server-side through tenant-scoped queries, and never keep money, permissions or other trust-bearing values in public properties.
- Keep component state small. No large collections in public properties. Prefer computed properties, pagination, lazy loading, `wire:model.blur` and debounced search over `wire:model.live`.
- Client-only behaviour (menus, modals, tabs, toggles) uses Alpine, not server round trips. Use `wire:navigate`, `wire:loading` and skeletons.
- Every component has a `Livewire::test()` test, including a Tenant B user calling Tenant A ids, validation failures and authorization failures.
- Livewire needs a connection. Show an offline banner and disable submit buttons while offline.
- Offline islands: screens that must work offline (teacher mark-entry grid, attendance register) are Alpine.js and Dexie components embedded in a Livewire page. They read and write through `/api/v1/sync/*` with idempotency keys, never through Livewire actions. Load the offline-islands skill before touching them.

=== .ai/06-brand-and-ux rules ===

# Brand and UX

Brand primary colour is `#149EE2` (Protrixx Tech Solutions). Define tokens once in `resources/css/tokens.css`, mapped into the Tailwind theme. Never use raw hex values in components.

| Token | Value | Use |
|---|---|---|
| primary-500 | `#149EE2` | Large decorative fills, chart series, accent bars, dark-mode accents |
| primary-50, 100, 200, 300, 400 | `#ECF8FD`, `#D5EFFB`, `#ABDEF8`, `#72C8F3`, `#3AB2EE` | Tints, hovers, focus ring on dark |
| primary-600 | `#1183BB` | Large text only (4.21:1 on white) |
| primary-700 | `#0D6996` | Solid buttons with white text (6.04:1), links, small text on white |
| primary-800, 900 | `#0A4F70`, `#073850` | Hover and pressed states, headings on tinted backgrounds |
| ink | `#0B1B2B` | Text on bright primary fills (5.82:1 on `#149EE2`) |
| dark-surface | `#0C1322` | Dark-mode base |

- White text on `#149EE2` is 2.99:1 and fails WCAG AA. Never put white text or icons on primary-500.
- Light and dark modes are both supported. Body text meets 4.5:1 and component edges 3:1 in both.
- CBC performance levels (EE, ME, AE, BE) have their own colours, distinct from brand blue, and are always shown with a text label.
- Per-school branding (logo, accent) applies to generated documents and the parent portal header only. School accent colours are auto-darkened until they pass contrast checks.
- An automated contrast test over every token pair fails CI below AA.
- Mobile-first, keyboard-first, low-data. English and Kiswahili for every user-facing string through `lang/`. WCAG 2.1 AA. Print views (reports, receipts, statements, ID cards) must print cleanly on A4.
- Role-based home screens: a bursar, a class teacher and a head teacher see different first actions. Every list has search, filters, export and a useful empty state. Errors say what happened and how to fix it.

=== .ai/07-kenya-domain-invariants rules ===

# Kenyan domain invariants

- CBC levels: Pre-Primary (PP1, PP2), Lower Primary (Grades 1-3), Upper Primary (Grades 4-6), Junior School (Grades 7-9), Senior School (Grades 10-12). Senior pathways: STEM, Social Sciences, Arts and Sports Science. Which levels a school offers is per-school configuration.
- 8-4-4 legacy: only Form 4 is live in 2027 and the last KCSE is 2027. Std 1-8 and KCPE are archive-only.
- CBC performance levels are EE, ME, AE, BE, each split in two (eight levels). KJSEA has no aggregate score. Ranking is off by default for CBC and on by default for 8-4-4, as a per-school toggle.
- All scales, bands, points and weightings are versioned data in `grading-spec/` schemes. Reports pin the scheme version they used. Never hardcode them anywhere else.
- Three terms per year; the calendar is data set per year.
- Identifiers: admission number (configurable format), NEMIS UPI, KNEC assessment number, birth certificate number, TSC number for staff. All optional until issued.
- Fees are built from vote heads. Each school uses its own M-Pesa paybill or till; Protrixx never holds school money.
- Fee-clearance gating of reports is a school setting, default off.
- Load the cbc-assessment, kcse-8-4-4, fees-and-ledger, mpesa-daraja or data-protection-kenya skill for details before working in those areas.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== livewire/core rules ===

# Livewire

- Livewire allows you to build dynamic, reactive interfaces in PHP without writing JavaScript.
- You can use Alpine.js for client-side interactions instead of JavaScript frameworks.
- Keep state server-side so the UI reflects it. Validate and authorize in actions as you would in HTTP requests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
