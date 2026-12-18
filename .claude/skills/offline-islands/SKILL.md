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
