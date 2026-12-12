# ADR-0014: Local actionable contrast recommendations

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-08
- Scope: DS-08 local Design Intelligence recommendations in the Design Studio

## Context

The Studio already calculates body-text/background and button-label/button contrast from validated saved theme colors. It did not suggest a concrete correction or let a designer compare the correction before changing saved data. The user authorized deterministic local tools without requiring an AI provider.

## Decision

- Add a deterministic recommendation service for the two existing text contrast pairs: `color_foreground` against `color_background`, and `color_on_primary` against `color_primary`.
- Only emit a recommendation when the current ratio is below 4.5:1. Compare opaque black and white against the current background and suggest the higher-contrast text color.
- Keep Preview separate from the token editor state. A preview overlay updates only the canvas and contrast specimen; it does not update Livewire token inputs or database values.
- Apply recomputes the recommendation server-side, requires `DesignSystemPolicy` update authorization, validates and persists the suggested HEX token through the existing save path, increments the optimistic lock, and does not create version history. Dismissal is scoped to the current user, design system, and theme in the session.
- Keep recommendations local and rule-based. Do not send saved tokens to an AI provider or describe the checks as a full accessibility audit or certification.
- Add no database schema or migration. Dismissal preferences are temporary session state; applied colors use existing token rows.

## Alternatives considered

1. **Deterministic black/white contrast suggestions (selected):** uses the existing WCAG relative-luminance calculation and validated color tokens with no external dependency.
2. **Apply changes immediately when previewing:** rejected because preview must not silently change a saved design.
3. **Persist dismissed recommendations in new tables:** rejected because dismissal is a personal, reversible UI preference that can use the existing session.
4. **Call an AI provider for suggestions:** rejected because these two corrections are directly computable and no provider call is authorized.

## Security, accessibility, and performance consequences

- Recommendation IDs and token fields are fixed by server code. Apply ignores arbitrary client token keys/values and recalculates from the current authorized theme.
- Preview values are selected from fixed `#000000` and `#FFFFFF` candidates and are applied only to CSS variables through the existing safe preview boundary.
- Viewers may inspect, preview, or dismiss suggestions in their own session; applying requires the workspace update policy.
- The check covers only two text pairs and the 4.5:1 text threshold. It does not assess all WCAG criteria, font size/weight, non-text contrast, component geometry, or certify a product.
- Computation is local and bounded to two pairs and four candidate calculations. No database read beyond the existing editor theme load and no new service dependency is added.

## Costs and dependencies

- No paid service, package, or external API. New copy requires English, French, and Arabic entries.
- The suggestion set is intentionally small. Expanding it requires additional deterministic rules with tests for safe preview, validated application, and honest scope labels.

## Affected modules and database impact

- `app/Support/DesignSystems/DesignSystemRecommendations.php` and `app/Livewire/DesignSystems/Editor.php`
- Design Studio recommendation panel, CSS, localization, and preview JavaScript
- Feature, JavaScript, and localization tests; Phase 6 verification and task records
- Database impact: none. No schema, migration, or MySQL write.

## Replacement and rollback

Rollback by reverting the recommendation service, Livewire actions, panel, localization, preview overlay, tests, and documents. Applied colors remain valid ordinary design-token values and should be retained unless the designer chooses to change them. Dismissal session keys expire with the session. No database rollback is needed.
