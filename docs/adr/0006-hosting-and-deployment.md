# ADR-0006: Hosting and deployment

- **Status:** DRAFT. Pending human decision (PLAN section 11, item 2: hosting region and written advice on cross-border data rules).
- **Date:** 2026-12-18

## Context

The system holds children's data under the Kenya Data Protection Act 2019 (schools are controllers, Protrixx is the processor). Where data lives matters legally, and the owner's no-paid-services rule limits tooling.

## Options

| Option | For | Against |
|---|---|---|
| AWS `af-south-1` (Cape Town) | Closest major region, managed MySQL, S3-compatible storage | Cross-border transfer rules need counsel's view; paid infrastructure |
| A Kenyan data centre | Data stays in country | Fewer managed services, more ops work |
| VPS with Forge/Envoyer | Matches team ops skills, low cost | Team runs backups, patching and monitoring |

## Constraints already fixed

- Environments: development, staging, production. Local MySQL 8.4 in development (no Sail or Docker).
- Linux production with Redis and Horizon (see ADR-0001); development uses the `database` queue.
- Daily backups with point-in-time recovery and a **quarterly restore drill**.
- No paid SaaS for observability: structured logs and Pulse.
- Secrets only through environment variables; staging and production never run Boost, tinker or the Boost MCP server (CI proves Boost is absent from a `--no-dev` install).

## Needed from the human

1. Region and provider, with written advice on the Act's cross-border rules.
2. Whether paid infrastructure (hosting itself) is acceptable under the no-paid-services rule. The rule was written about libraries and services in the codebase; hosting cost is unavoidable but needs an explicit statement.

This ADR is finalised before the first staging deployment.
