# ADR-0012: Store font weights and bounded fluid typography as tokens

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 6 DS-04 body/heading font weights and stepped/fluid type scaling

## Context

The Studio already stores desktop and mobile body/heading sizes per theme. The user-authorized typography work also needs editable font weights and fluid scaling that stays deterministic in preview and exported CSS. Values must pass the existing token import/save pipeline and remain safe to emit as CSS.

## Decision

- Add `type_body_weight` and `type_heading_weight` tokens with the existing typography category and a `font_weight` input type. The accepted weights are the fixed string values `300`, `400`, `500`, `600`, `700`, `800`, and `900`.
- Add `type_scale_mode` with `stepped` and `fluid` as the only accepted values. New and existing themes default to `stepped`, preserving the 48rem mobile breakpoint behavior until an editor opts into fluid mode.
- In fluid mode, use the existing mobile and desktop body/heading sizes as endpoints. Exported CSS derives `clamp()` values that interpolate across a fixed 320px-768px viewport range. The Studio preview calculates the same interpolation with container-width units so its desktop/tablet/mobile canvas can show the transition.
- Keep generated CSS syntax and interpolation bounds in application code. Do not store arbitrary CSS, formulas, or user-configured breakpoints.
- Backfill missing weight/mode values with data migration 000015 using the theme/token unique key. Re-running the migration does not replace existing rows.

## Alternatives considered

1. **Fixed font-weight allow-list and `stepped`/`fluid` enum (selected):** supports normal type controls while preventing arbitrary CSS values.
2. **Free-form font-weight or scale-mode fields:** rejected because these values enter inline preview styles and exported CSS.
3. **Add separate min/max size fields for fluid typography:** rejected for this increment because existing saved mobile and desktop sizes already provide clear interpolation endpoints.
4. **Always use fluid scaling:** rejected because it would change package behavior for existing themes without an explicit user selection.

## Security, accessibility, and performance consequences

- PHP and JavaScript accept only the same weight and scale-mode allow-lists. Size endpoints remain bounded to 8-128 CSS pixels and `px`/`rem` values.
- Exported `clamp()` values are generated from parsed numeric sizes. User text cannot enter a media query or formula.
- Fluid math is a small, deterministic calculation and adds no requests, dependency, provider call, or recurring work. Studio preview uses CSS container sizing; browser validation remains pending.
- Very light or heavy weight choices may affect legibility for a particular self-hosted font. The editor exposes only common weights and does not claim an accessibility audit.

## Costs, dependencies, and affected modules

- No new dependency, paid service, table, column, external request, or production change was introduced.
- Affected modules: defaults, token validator/presentation, data migration 000015, Studio typography editor and preview JS/CSS, deterministic package CSS/components, English/French/Arabic copy, feature/JavaScript tests, Phase 6 report, verification docs, and handover.
- Migration 000015 was applied only to local Laragon MySQL 8.4.3 `formiq`, adding three rows for the existing theme. The local schema now reports 19 migrations and 33 design-system tokens.

## Migration, replacement, and rollback

Migration 000015 inserts missing body/heading weight and scale-mode tokens and has an intentional no-op `down()` to preserve future user edits. Removing the editor or fluid exporter leaves safe, unused token values; the prior stepped output remains the fallback. Reverting or removing token rows requires explicit review of saved values. No production database, deployment, or destructive rollback is authorized.

## Approval

Phase 6 implementation is authorized by ADR-0004. This decision accepts font-weight and bounded fluid-type controls; font catalog/licensing, browser review, shared component registry, recommendations, and other authorized modules remain in progress.
