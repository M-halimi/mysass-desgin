# ADR-0032: Component variants and isolated state previews

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-12
- Scope: Phase 6 DS-01, DS-05, DS-09, and task 6.1
- Related: ADR-0004, ADR-0007, ADR-0028, ADR-0030

## Context

The shared registry listed Button, Input, and Card variants, but the editor did not let users select or save them. Its state control also applied one selected state to every sample, which made component-specific behavior difficult to inspect.

## Decision

- Persist each component's selected variant in its existing configuration JSON, using the variants already declared by `ComponentRegistry`. New defaults are Button `primary`, Input `text`, and Card `plain`.
- Validate variants server-side against the registry before saving. Unknown variants are rejected; arbitrary CSS values are not accepted.
- Normalize legacy component rows and version snapshots without a variant to the registry default. Package generation and snippet exports use the same fallback.
- Render the selected Button, Input, and Card variants in the local preview and deterministic package/snippet outputs. Input variants use only the registered native input types.
- Keep interaction-state selection local to Alpine. Each registered preview component has its own allow-listed state. State selection changes no saved system data and creates no Livewire request.

## Alternatives

- A new database column or variants table would add schema and migration work for values that already fit the component configuration JSON.
- Keeping one global preview state would make an Input error state also affect the Button and Card; independent local states avoid that coupling.
- Accepting arbitrary class names, CSS, or input types would undermine deterministic rendering and create unnecessary injection risk.

## Security, performance, and cost

The server allow-list is the source of truth for persisted variants. The browser also bounds preview/export values to the same registered names. Generated CSS selectors and styles come from static definitions; user-authored values are rendered as text. Existing workspace policies and optimistic locking continue to guard writes. The change adds no package, provider, paid service, migration, network request, or production database activity.

The configuration JSON is small and uses existing reads/writes. No extra queries are introduced.

## Data, migration, and rollback

No migration or backfill is needed. Existing rows and snapshots without a `variant` key continue to resolve to their registry defaults. New saves include the selected variant in existing JSON; snapshots and duplicates preserve it.

Do not remove the variant validation/normalization code while saved component rows or immutable snapshots contain variant keys. A rollback that removes support must first provide a compatibility path for both current rows and historical snapshots; do not edit immutable version snapshots in place. The preview-state map is client-only and needs no cleanup.

## Verification and boundaries

Feature tests cover variant defaults, allow-list rejection, legacy fallback, save/snapshot/duplicate behavior, and package output. JavaScript tests cover independent states and safe CSS/Tailwind/JSON snippets. Full Pest, JavaScript, scoped PHPStan, Pint, Blade cache, and Vite checks are recorded in `TESTING.md` and the Phase 6 report.

Studio browser, responsive, keyboard, screen-reader, and performance review was not performed. This ADR does not close DS-01 or DS-10.
