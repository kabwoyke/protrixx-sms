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
