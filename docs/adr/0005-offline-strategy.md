# ADR-0005: Offline strategy

- **Status:** Accepted in principle (Phase 0). Built in Phase 8; the mark-entry grid depends on Phase 4A.
- **Date:** 2026-12-18

## Context

Many schools have poor connectivity. Livewire needs a live connection and every interaction is a round trip, so making the whole app offline-capable would mean a second front-end stack, which the project rules out.

## Decision

Offline support is deliberately narrow.

1. **Offline islands** for the two screens that must work without signal: teacher mark entry and attendance registers. Each is an Alpine.js plus Dexie (IndexedDB) component embedded in a Livewire page. It reads and writes through `/api/v1/sync/*` with idempotency keys, never through Livewire actions.
2. **Everything else is online-only.** A service worker (Workbox through `vite-plugin-pwa`) caches the app shell and last-seen read-only pages (results, balances, notices) so the parent PWA opens without signal. Actions show an offline banner and disable submit buttons until the connection returns. The banner already exists (`x-offline-banner`).
3. **Conflicts:** per-cell flags; last-write-wins by default, with a review screen when two edits collide.
4. **The server is the authority.** It recomputes grading levels on every sync using the PHP evaluator (ADR-0003); the TypeScript evaluator is a preview only.
5. **Last-resort fallback:** Excel or CSV mark sheets (print, fill, import) for schools where even this is not workable.

## What Phase 0 provides

The API foundation the islands will use (`/api/v1`, Sanctum bearer tokens, one error shape with stable codes, OpenAPI contract), the offline banner, and the TypeScript grading evaluator. The idempotency-key middleware is added with the first sync endpoint in Phase 8.

## Built in Phase 4A

The mark grid and its sync API are built. They use the signed-in session and CSRF instead of a bearer token, so the token-lifetime question below applies only if an island must later work after the session ends. Idempotency keys are stored per school in `sync_operations`. The service worker is still Phase 8.

## Consequences

- Tokens for offline clients must survive long offline periods; the 30-day default expiry and refresh behaviour need a decision before Phase 8.
- Any new screen claiming offline support needs the offline-islands skill and its own conflict tests.
