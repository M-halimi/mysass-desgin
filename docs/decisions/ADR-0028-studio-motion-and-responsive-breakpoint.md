# ADR-0028: Bounded component motion and responsive breakpoint settings

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-11
- Scope: DS-07 component motion presets and the DS-03/DS-07 saved mobile breakpoint
- Related: ADR-0004, ADR-0007, ADR-0025, ADR-0026, ADR-0027

## Context

The Studio already stored sparse mobile component token mappings, while preview and package output used a fixed 768px breakpoint. DS-07 also needed per-component motion choices. Both features must preserve old design systems, immutable history, deterministic package output, reduced-motion behavior, workspace authorization, and the rule that user input cannot become executable CSS.

## Decision

- Store the single mobile breakpoint in the existing `design_systems.settings` JSON field as `mobile_breakpoint_px`. Accept integer values from 480 through 1024; use 768 for missing or invalid legacy values.
- Use that value consistently in the Studio's responsive preview, mobile token/type behavior, saved snapshots, duplication, restore, and deterministic package CSS/documentation.
- Keep the value numeric through rendering. No user-authored media query, selector, CSS declaration, or arbitrary CSS is accepted.
- Store per-component motion presets in nullable `design_system_components.motion_configuration` JSON. The effect allow-list is `none`, `lift`, or `press`; duration tokens are `motion_fast` and `motion_standard`.
- Keep reduced-motion overrides in the Studio and generated CSS. Old component rows with null motion configuration resolve to registry defaults.

## Alternatives

- A new relational table or dedicated columns were rejected because these settings are small, bounded extensions of existing design-system configuration and component JSON.
- Arbitrary CSS and unrestricted breakpoint strings were rejected because they would put user input in executable stylesheet output.
- A fixed global breakpoint was rejected because the responsive authoring milestone calls for a saved, user-adjustable breakpoint.

## Security, performance, and cost

The editor authorizes writes through the existing design-system policy and optimistic lock version. The action validates the breakpoint again before storing it. Package generation normalizes legacy or malformed values to 768 and interpolates only an integer into `max-width`. Motion effects and duration references are allow-listed and validated against semantic motion tokens. The implementation adds no request-time network activity, provider, paid service, or dependency. Preview work is local and constant-sized.

## Data, migration, and rollback

Migration `2026_12_11_000028_add_motion_configuration_to_design_system_components.php` adds a nullable JSON field with no backfill and was applied only to local development MySQL after verifying `APP_ENV=local`. It adds no table and preserves the 12 existing component rows. The responsive breakpoint uses an existing JSON field and requires no migration. Rolling back application code preserves saved JSON and the migration file; dropping the motion column would lose saved motion choices and is not part of routine rollback.

## Verification and boundaries

SQLite feature tests cover persistence, bounds, undo/redo, snapshots, duplication, and generated CSS. JavaScript tests cover responsive preview selection. PHPStan is scoped to the Studio implementation; the complete project still has previously recorded findings outside this scope. Local MySQL schema checks are read-only after migration 000028. Browser review remains pending. No scanner/provider, live payment, production database, or deployment behavior is authorized by this ADR.
