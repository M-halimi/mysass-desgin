# ADR-0011: Persist responsive typography overrides as validated tokens

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 6 DS-04 responsive body and heading sizes, Studio preview, and deterministic CSS export

## Context

The Studio already stores theme-specific typography values in normalized token rows. Its device preview changed canvas width, but it did not apply separate mobile body and heading sizes. The implementation needs persistent overrides for existing and new design systems, workspace authorization through the current editor, validated CSS output, and no changes to historical snapshots.

## Decision

- Store mobile values in two existing-table token rows: `type_body_size_mobile` and `type_heading_size_mobile`. Both use the existing `typography` category and `font_size` validator and support bounded `px` and `rem` values.
- Seed the values for newly created themes from their preset body/heading values. For existing themes, migration 000014 derives them from the current saved values using factors of 0.9375 for body and 0.875 for headings, preserving the input unit and the existing 8-128 CSS-pixel bounds.
- Use unique-key `insertOrIgnore` backfill so rerunning the migration never replaces a mobile value that already exists. The migration is data-only; it does not alter the token table schema or rewrite immutable version snapshots.
- In the Studio preview, apply mobile sizes when the preview selector is set to mobile. In exported CSS, apply them to the base body and heading variables under the fixed `max-width: 48rem` breakpoint.
- Keep token values as plain validated sizes. Breakpoint syntax and CSS structure remain application-owned constants.

## Alternatives considered

1. **Use two validated token rows per theme (selected):** fits existing theme-scoped persistence, import validation, snapshots, workspace policy checks, and package output.
2. **Store breakpoint maps in a JSON field:** rejected because it duplicates token validation and requires changes to editor state, snapshot semantics, import/export, and legacy normalization.
3. **Use only CSS `clamp()` calculations:** rejected because the user needs editable mobile values that can be previewed and exported deterministically.
4. **Use an editable breakpoint token:** deferred. It would introduce user-controlled responsive structure and needs a wider design for multiple breakpoints and overrides.

## Security, accessibility, and performance consequences

- Both mobile tokens use the existing server-side `font_size` validator for 8-128 CSS pixels and are accepted only as `px`/`rem`; arbitrary CSS and media-query input cannot enter the stylesheet.
- Preview CSS uses normal device-width controls and keyboard-operable text inputs; generated selectors have no additional JavaScript requests. Localized field labels cover English, French, and Arabic.
- Export generation adds one bounded media block per theme. It does not contact a provider or execute user content.
- The fixed 48rem breakpoint is not configurable. Studio-specific browser/responsive review remains pending.

## Costs, dependencies, and affected modules

- No new dependency, paid service, table, column, or external call was added.
- Affected modules: `DesignSystemDefaults`, migration 000014, token editor view/JavaScript/CSS, deterministic package CSS, English/French/Arabic copy, SQLite feature/JavaScript tests, Phase 6 report, verification record, and handover.
- The authorized migration was applied only to the local Laragon MySQL 8.4.3 `formiq` database. It added two token rows to the single existing theme. Production was not accessed.

## Migration, replacement, and rollback

Migration 000014 backfills only missing mobile token keys. Its `down()` is intentionally a no-op so a rollback cannot erase a user's edited sizes. Reverting the code leaves harmless token rows that older editors can ignore; reapplying the migration preserves values because of the theme/token unique key. A future explicit replacement can read or transform the saved token values, but must not delete them automatically. No table drop, destructive migration, production change, or deployment is authorized here.

## Approval

Phase 6 implementation is authorized by ADR-0004. This decision accepts responsive mobile overrides only; font-weight controls, fluid type rules, browser review, and broader Studio milestones remain in progress.
