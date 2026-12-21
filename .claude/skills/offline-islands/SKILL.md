---
name: offline-islands
description: Offline-capable screens built as Alpine.js plus Dexie islands inside Livewire pages. Use when building or changing the teacher mark-entry grid, attendance register, sync endpoints, service worker caching or conflict handling.
---

# Offline islands

Livewire needs a connection. Offline support is deliberately narrow:

- Offline islands: teacher mark entry and attendance registers. Alpine.js components using Dexie (IndexedDB), embedded in a Livewire or Blade page.
- Everything else is online-only. The service worker (Workbox) caches the app shell and last-seen read-only pages so the parent PWA opens without signal. Actions show an offline banner and are disabled.
- Fallback for very poor connectivity: Excel or CSV mark sheets (print, fill, import).

## Data flow

1. The island loads its roster and assessment definitions through `/api/v1/sync/*` and stores them in Dexie.
2. User edits write to Dexie immediately with a client-generated idempotency key per change.
3. When online, the island posts queued changes to `/api/v1/sync/*` in order. The server validates, authorizes, applies, and recomputes levels with the PHP grading engine. Client-computed levels are advisory only.
4. Server responses return the authoritative values; the island reconciles.

## Rules

- Never call Livewire actions from an island for data changes. Use the sync API.
- Idempotency: replaying the same key must change nothing.
- Conflicts: last-write-wins by default with per-cell conflict flags; when two edits collide, show a review screen.
- Locked or submitted assessments reject edits server-side even if the client still has them.
- Keyboard-first grid: tab and enter navigation, paste from Excel, autosave, visible offline and sync states.
- Keep JavaScript framework-free: TypeScript modules and Alpine only. Test sync logic with Vitest; test journeys with Pest browser tests including an offline scenario.
- Sync endpoints are tenant-scoped like everything else and covered by the cross-tenant test.

Related skills: grading-engine, tenancy-testing.

## The mark grid (the pattern to copy)

- Server: `GridData` (GET) and `SaveResults` (POST) behind `/api/v1/sync/*` routes in `routes/tenant.php`, so they use the session and CSRF; no token is stored in the browser. The GET returns a fresh CSRF token.
- Each change has its own key; `sync_operations` remembers applied keys. Refusals are not remembered.
- `base_revision` is what the person had seen. A later unseen edit wins and the replaced value stays in `conflict` until settled.
- Client: `resources/js/marks/` (`session.ts` is the engine, testable with `fake-indexeddb`; `grid.ts` is the Alpine part). Loaded by its own Vite entry on its page only, reached by a full page load.
- The local copy holds the least data possible and belongs to one person: `resources/js/marks-privacy.ts` wipes it at sign-out and when someone else signs in. A new island must be covered by it.
- An open page works without a connection. Opening it without one needs the service worker (Phase 8).

## Changing the sync contract

Devices hold queued changes made by the old page. A new field must be optional on the server, default to the old meaning, and stay out of the idempotency hash when it has its default, or a retried change is refused as `key_reused` (see `exempt` in `SaveResults`).
