# ADR-0010: Derive the modular type scale from saved size tokens

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 6 DS-04 typography editing, preview, and existing CSS/JSON export paths

## Context

The Studio already persists validated `type_body_size` and `type_heading_size` tokens per theme and exports both through CSS and JSON. The authorized typography lab needs scale presets and a live type hierarchy. Adding an independent ratio setting would require updating workspace settings, immutable snapshots, imports, package exports, and legacy systems that have only size tokens.

## Decision

- Offer seven bounded ratios: 1.067, 1.125, 1.2, 1.25, 1.333, 1.414, and 1.5.
- Selecting a ratio calculates `heading size = body size × ratio²`, respects the existing 8-128 CSS-pixel validation range, and updates the existing `type_heading_size` field through its normal Livewire event path.
- Derive the displayed ratio from the saved body and heading sizes as `sqrt(heading/body)`. The H1/H2/H3/body/caption specimen derives its sizes from that ratio and updates on edits.
- Keep the existing body/heading token values as the source for CSS and JSON exports. Do not store a second ratio value or create a migration.
- If the body size is too large to form a ratio within the supported heading range, disable the ratio selector while keeping direct size editing available.

## Alternatives considered

1. **Derive the ratio from the existing body/heading tokens (selected):** preserves current import/export/snapshot semantics and supports existing design systems without a backfill.
2. **Add a persisted `type_scale_ratio` token or settings field:** rejected for this increment because it introduces migration/backfill and duplicated state that can drift from manually edited sizes.
3. **Keep the scale ratio only in browser state:** rejected because the user would select a ratio with no persisted result. The selected ratio instead updates the already-persisted heading token.

## Security, accessibility, and performance consequences

- The selector offers a fixed allow-list. Calculated heading values use the existing font-size validator; user input is not interpreted as arbitrary CSS.
- The native select supports keyboard operation. The specimen has an accessible group label, localized sample copy, and a narrow-screen single-column layout. Studio browser and assistive-technology review remain pending.
- Five specimen rows use bounded client-side arithmetic. They add no requests, database rows, or recurring work.
- The ratio is approximate after two-decimal/rem rounding and when users directly edit the heading size. The specimen reflects the resulting saved values, not an independent promise that the prior selected preset remains exact.

## Costs and affected modules

- No cost, new dependency, migration, or production service was introduced.
- Affected files/modules: the active Design System editor Blade view, `formiq-design-systems.js`, Studio CSS, English/French/Arabic copy, Design Studio feature/JavaScript tests, Phase 6 status/report, and handover documentation.

## Migration, replacement, and rollback

No schema migration is required. Existing and new design systems continue to use their existing body and heading tokens. Rollback removes the ratio selector and specimen UI/event code; any selected ratio already stored in `type_heading_size` remains an ordinary supported heading size and does not need data conversion.

## Approval

Phase 6 is authorized by ADR-0004. This decision covers the modular-scale editing increment only; font-weight controls, fluid/responsive type rules, broader font catalog/licensing, and Studio browser review remain in progress.
