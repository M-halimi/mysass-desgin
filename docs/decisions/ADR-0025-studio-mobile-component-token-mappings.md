# ADR-0025: Responsive mobile token mappings for Studio components

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-09
- Scope: DS-03 sparse mobile overrides for registered component token fields

## Context

The Studio preview already switches among desktop, tablet, and mobile widths, and Button/Input/Card definitions map validated semantic tokens to visual properties. Component mappings were static across viewports, so the preview and deterministic package could not express a mobile-specific semantic token while preserving desktop settings.

## Decision

- Add nullable JSON mobile_configuration to design_system_components. It stores sparse field-to-token mappings; a missing or empty field inherits the base configuration.
- Restrict keys to fields in the shared Button/Input/Card registry. Each selected value must reference a semantic token in the matching category.
- Keep the mapping on the component rather than the theme. Token keys resolve against each selected theme, preserving light/dark theme behavior.
- In the Studio preview, apply mobile mappings only when the selected viewport is mobile. Tablet and desktop continue to use the base mapping.
- Generate package CSS under the application-owned max-width: 48rem media query. Use only validated token custom properties; accept no raw CSS declarations or user-controlled breakpoint.
- Preserve compatibility with legacy snapshots and API clients that omit mobile_configuration. Old API writes retain the saved mobile mapping; an explicit empty map clears it.
- Keep this as a bounded override for registered fields. Custom breakpoint authoring and arbitrary styling overrides are not part of this increment.

## Alternatives considered

1. **Sparse token-key mappings in an additive JSON column (selected):** fits the existing component persistence model, leaves existing configuration unchanged, and supports strict allow-list validation.
2. **Store CSS declarations or style strings in component configuration:** rejected because arbitrary CSS would bypass the token value and property validation boundary.
3. **Duplicate all component configuration per viewport:** rejected because it copies unchanged settings, creates drift, and makes inheritance unclear.
4. **Add a responsive row/table per property and breakpoint:** rejected for this bounded fixed-mobile slice because it adds relational complexity without a need for custom breakpoints or many viewport tiers.
5. **Preview-only overrides:** rejected because a saved setting must also survive snapshots, duplication, and deterministic export.

## Security, performance, and cost

- The shared component registry allow-lists component keys, mapping fields, and token categories. Selected tokens must be semantic and validated in the theme token set.
- CSS generation converts validated token keys into known CSS custom-property names. No user-authored CSS, selectors, media query, or breakpoint is accepted.
- Each component stores only explicitly selected overrides; unset values remain inherited. No extra reads, background work, provider, or paid service is required.
- The nullable JSON column adds one bounded field per component row; existing rows are not backfilled and existing configurations are not rewritten.

## Dependencies and affected modules

Uses Laravel/Eloquent casts and migrations; the shared ComponentRegistry; CreateDesignSystem, SaveDesignSystem, DuplicateDesignSystem, and DesignSystemSnapshot; Livewire validation and restore/undo history; the Studio Blade editor and Alpine preview; package snapshot validation, CSS, and documentation; controller validation; EN/FR/AR copy; and tests. Migration 000027 adds the nullable JSON column. No package dependency is introduced.

## Database impact, replacement, and rollback

Migration 000027 adds nullable JSON mobile_configuration to design_system_components without a backfill. It was applied only to local MySQL 8.4.3. The schema now has 31 applied migrations and 43 tables. Existing component rows remain unchanged and the rollback-only smoke left no new systems or versions.

The migration down path is intentionally a no-op to preserve authored mappings. To roll back application code, keep the column and data; old code ignores the extra field and continues reading the base configuration. Do not automatically drop the column on a populated database.

## Verification

- Full Pest: 152 tests / 1203 assertions; focused authoring/package tests: 29 / 318.
- Scoped PHPStan: 0 errors; JavaScript suite: 17 tests; Pint and 385-file PHP lint passed.
- Blade cache, 12 Studio routes, JavaScript syntax, and Vite production build passed.
- Local MySQL migration/schema check passed. A rollback-only transaction verified save, duplicate, and generated mobile CSS.
- Studio browser responsive/keyboard/screen-reader review and full Studio HTTP request-flow smoke against MySQL remain pending.
- No production database, provider, paid service, or deployment was accessed.

## Approval

ADR-0004 and ADR-0007 authorize the Phase 6 Studio improvements. This decision does not authorize production schema changes, scanner/provider work, live payment processing, paid services, or deployment.
