# ADR-0001: Versions, packages and tooling

- **Status:** Accepted (Phase 0)
- **Date:** 2026-12-18

## Context

Phase 0 pins what the project is built on, so later phases use APIs that match what is installed and not what anyone remembers. Everything below was read from `composer show --direct`, `npm ls` and `php artisan --version` on 2026-12-18.

## Decisions

### Runtime and data

| Item | Version | Notes |
|---|---|---|
| PHP | 8.4.15 | `declare(strict_types=1)` everywhere, enforced by Pint and an architecture test |
| Laravel | 13.48.0 | |
| MySQL | 8.4.7 (local), `mysql:8.4` in CI | InnoDB pinned in `config/database.php`: the local WAMP server defaults to MyISAM, which silently drops foreign keys |
| Livewire | 4.4.13 | Class-based components (`app/Livewire/<Module>`) and `Route::livewire()`. Single-file components are not used, to keep the module layout in `.ai/guidelines/01` |
| Sanctum | 4.5.0 | Bearer tokens only. SPA cookie route disabled. Tokens expire (30 days default) and carry a `ptx_` prefix so secret scanners can find leaks |
| Tailwind / Vite | 4.3.5 / 8.4.4 | Tokens in `resources/css/tokens.css` mapped through `@theme inline` |
| Node | 24 | Local and CI |

### Quality tooling (all dev-only)

Pest 4.7.8 (with the Laravel and browser plugins), PHPUnit 12.5.33, Larastan 3.16.0 at level 8, Pint 1.33.0, Infection 0.35.16 (installed, no config until grading or ledger logic exists), Vitest 5.1.2, TypeScript 6.0.3, ESLint 10.17.0, Playwright 1.66.1, `opis/json-schema` 2.6.3 and `ajv` 8.20.0 (validate the grading JSON schema in both test suites), `dedoc/scramble` 0.13.55 (OpenAPI).

Update 2026-12-19: commitlint and the `commit-msg` hook were removed at the owner's request.

`composer verify` runs Pint, Larastan, Pest, ESLint, `tsc`, Vitest and the build. A production install (`composer install --no-dev`) removes Boost, Pest, Larastan, Infection, Scramble and `opis/json-schema`; CI proves it.

### No paid services (owner rule, 2026-12-18)

Every package and tool must be free and open source and work without a paid plan or account.
- **Sentry dropped.** Errors go to the structured JSON logs (with central redaction) and, later, Laravel Pulse. Telescope is local only.
- **Gitleaks** is used as the free CLI binary, not the GitHub Action (the Action needs a licence key for organisations).
- **Metered providers the product needs are an open decision, not a default:** SMS (Africa's Talking), M-Pesa (Daraja), and email (SES or Resend). They are raised with the owner before Phases 6 and 7 (see OPEN-QUESTIONS).

### UI components: in-house Blade components, not Flux

`resources/views/components/ui/*` (button, card, badge) plus layout components. Reasons: full control of the contrast rules in the brand tokens (white on `#149EE2` fails WCAG AA), no licence question, no extra dependency tied to Livewire's release cycle. Revisit if the component count makes the in-house library a maintenance burden.

### Filament admin console: not adopted (decided in Phase 1)

Phase 1 built the Protrixx console in-house with Livewire and the brand tokens, on its own `platform` guard. Reason: Filament's support for Laravel 13 and Livewire 4 could not be confirmed, and the console is small (schools, flags, impersonation, audit). Revisit if the console grows into many CRUD screens.

Original note, kept for history:

Not installed. The super-admin console is needed once tenant and plan management exist (Phase 1). Decide then, and record the result as a new ADR.

### Horizon: not installed locally

`laravel/horizon` needs `ext-pcntl` and `ext-posix`, which do not exist on Windows PHP. Faking them with `config.platform` would apply to production installs too. Development uses the built-in `database` queue worker. Horizon and Redis are the Linux staging and production choice and are added with the hosting decision (ADR-0006).

### Larastan scope

`phpstan.neon` analyses `app`, `bootstrap/app.php`, `database` and `routes` at level 8. `config` (skeleton noise) and `tests` (PHPStan cannot see Pest's `$this`) are excluded. Tests are covered by the tests themselves and by Pint.

### Laravel Boost (2.11.1)

Tools exposed in this setup: `browser-logs`, `database-connections`, `database-query`, `database-schema`, `get-absolute-url`, `last-error`, `read-log-entries`, `record-rule`, `search-docs`. **There is no `application-info` and no tinker tool.** CLAUDE.md section 2 was corrected to match. Versions come from `composer show --direct`, `php artisan --version` and `package.json`.

Two operational facts learned the hard way:
1. `boost:update` treats any prose mention of its literal block tag in `CLAUDE.md` as the start of its generated block and overwrites everything after it. Never write that tag in prose.
2. `boost:update --no-discover` is deterministic: two runs leave identical files, so CI can fail on a diff.

### ID strategy

ULIDs. See ADR-0002.

## Consequences

- Version-sensitive code is checked against this table. When a package is upgraded, update it here in the same change.
- Browser tests (Pest plus Playwright) could not be run on the Windows development PHP: the plugin's launcher exits immediately there. They run in Linux CI. Treat the browser smoke as unverified until the first CI run.
