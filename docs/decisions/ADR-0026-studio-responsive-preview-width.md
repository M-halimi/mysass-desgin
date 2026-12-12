# ADR-0026: Bounded responsive preview widths in Studio

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-09
- Scope: DS-03 local responsive preview width control

## Context

The Studio canvas had desktop, tablet, and mobile presets. That showed only three fixed widths, even though saved mobile typography and registered component token mappings use a fixed responsive threshold. A designer needs to inspect widths near that threshold and between presets without saving viewport settings or authoring arbitrary CSS.

## Decision

- Keep the three presets and assign representative canvas widths: mobile 375px, tablet 768px, and desktop 1280px.
- Add a numeric range control bounded from 320px through 1440px. The displayed canvas width and responsive class update locally in Alpine.
- Apply mobile component mappings and stepped mobile typography at widths less than or equal to 768px, matching the existing 48rem application breakpoint.
- Keep the width state preview-only. Do not save it, send a request for every slider change, add a migration, or allow custom breakpoints or raw CSS values.
- Expose the range input with a label, live output, and accessible value text.

## Alternatives considered

1. **Bounded local width range (selected):** reuses the existing preview and fixed responsive rule, works without persistence, and covers widths between device presets.
2. **Persist each workspace's viewport preference:** rejected because it is editor state rather than design-system content and would add writes for a preview-only choice.
3. **Allow user-defined breakpoint values:** deferred because responsive token mapping and package CSS currently have one application-owned 48rem boundary.
4. **Accept arbitrary component CSS overrides:** rejected because raw values would bypass token and property validation.

## Security, performance, and cost

- The range element constrains input to 320-1440; the preview helper accepts only finite numeric values and clamps to that range.
- Width changes run in the local preview and do not invoke Livewire or change saved state.
- No database rows, provider calls, dependencies, paid services, or runtime network requests are introduced.
- Visual correctness and keyboard behavior still need browser review; test coverage is not a substitute for that review.

## Dependencies and affected modules

Uses the existing Alpine Studio editor, Blade preview canvas, app CSS, and EN/FR/AR copy. JavaScript tests cover preset widths, clamping, and mobile mapping behavior. No Laravel API, schema, package, or external service is added.

## Database impact, replacement, and rollback

There is no database impact and no migration. To roll back, remove the slider, local width helper, related styles/copy, tests, and documentation; retain mobile component mappings and their existing schema. The original three preset preview continues to work.

## Verification

- Full Pest: 152 tests / 1203 assertions; JavaScript: 18 tests / 0 failures.
- Pint passed; PHP syntax passed for 185 non-vendor files; Blade cache/clear and all 12 Studio routes passed.
- Vite production build passed. PHPStan was not rerun because this increment changed no PHP source.
- Browser responsive/keyboard/screen-reader review remains pending.
- No MySQL write, production database, scanner/provider, paid service, or deployment was used.

## Approval

ADR-0004 and ADR-0007 authorize this Phase 6 improvement. This decision does not authorize production schema changes, scanner/provider work, live payment processing, paid services, or deployment.
