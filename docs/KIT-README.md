# Protrixx SMS AI kit: how to install

You create the Laravel project yourself; Claude Code starts from it in Phase 0.

```
composer create-project laravel/laravel protrixx-sms
cd protrixx-sms
git init && git add -A && git commit -m "chore: laravel skeleton"
```

1. **Copy the kit into the project root, keeping paths:** `CLAUDE.md`, `PLAN.md`, `.ai/`, `.claude/`, `docs/`.
2. **Install Livewire** (so Boost generates guidelines for it): `composer require livewire/livewire`.
3. **Local services:** your own local MySQL 8.4 (no Sail or Docker). Redis is optional locally; the `database` queue and cache drivers work in dev. Claude Code records this in ADR-0001.
4. **Point `.env` at MySQL.** Recent Laravel skeletons default to SQLite, which this project does not use (tests must run on MySQL). Check `php artisan migrate` works.
5. **Install Boost** (after steps 1 to 3 so it sees your packages and appends its block to our `CLAUDE.md`):
   ```
   composer require laravel/boost --dev
   php artisan boost:install      # choose Claude Code; enable guidelines, skills and MCP
   ```
6. **Check:** hand-written content in `CLAUDE.md` is intact with Boost's `<laravel-boost-guidelines>` block appended at the bottom; `/mcp` in Claude Code shows `laravel-boost` connected.
7. **Commit everything**, including generated files. Do not gitignore `CLAUDE.md`.
8. **Start Claude Code** in the project and say: "Read CLAUDE.md and PLAN.md. Begin Phase 0: enter plan mode, give me the task plan, and wait for my approval before writing code."

Rules: edit `.ai/`, never Boost's generated block; run `php artisan boost:update` after changing `.ai/`; run `php artisan boost:update --discover` after installing packages.

Review `.claude/settings.json` before use: it pre-approves common safe commands, denies `.env` reads and force pushes, and runs Pint after edits. It deliberately does not pre-approve Boost's tinker or database tools.
