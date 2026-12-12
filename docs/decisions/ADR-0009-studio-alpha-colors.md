# ADR-0009: Store Design Studio color opacity in validated HEX tokens

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 6 tasks 6.1 and DS-04 color editing, preview, contrast, import, and export

## Context

The Studio initially stored only six-digit sRGB hexadecimal colors. The authorized color workbench needs HEX, RGB/RGBA, HSL, OKLCH, opacity editing, generated shades, saved values, and deterministic exports. The existing normalized token value column stores strings up to 255 characters and all save/import/export paths already use a shared token-type validator. A separate opacity field would require a coordinated schema, snapshot, import, and export change despite the existing value being sufficient.

## Decision

- Accept only `#RRGGBB` and `#RRGGBBAA` for persisted color values. Existing six-digit values remain valid and unchanged.
- Parse user-entered HEX, RGB/RGBA, HSL, and OKLCH in the color helper, then normalize the result to one of the validated HEX forms before it reaches Livewire state.
- Keep the native color picker for the RGB channels and use a separate bounded 0-100 opacity control. Both write the same canonical token value.
- Generate eleven lightness steps in OKLCH while retaining the source token's alpha byte.
- Composite a translucent background over white and a translucent foreground over that resolved background before calculating WCAG relative luminance.
- Reuse the same value for saved token JSON and CSS variables. Package exports may contain eight-digit CSS hex values.
- Add no database migration, package dependency, external service, or runtime color API.

## Alternatives considered

1. **Store opacity in the existing token value as `#RRGGBBAA` (selected):** one validated value follows existing Livewire, snapshot, JSON import/export, and CSS export paths without schema change.
2. **Add an opacity column per token:** rejected because it adds migration, snapshot, importer, exporter, and rollback surface without adding information the current string column cannot store.
3. **Persist arbitrary `rgba(...)`, `hsl(...)`, or `oklch(...)` strings:** rejected because it expands the CSS value grammar throughout server validation, preview, exports, and contrast calculations and makes safe output harder to audit.
4. **Keep alpha preview-only:** rejected because selected opacity would not survive save, snapshot, import, or export.

## Security, accessibility, and performance consequences

- Exact regular expressions bound color input to six or eight hexadecimal digits after parsing. Arbitrary CSS, functions, variables, and URL values remain rejected by server validation.
- Token import uses the same type validator. User text is not inserted into executable code or interpreted as markup.
- The native picker, labeled opacity slider, visible selected value, invalid-input message, keyboard focus ring, and localized labels support accessible editing. Browser and assistive-technology review is still pending.
- Contrast is an informative pair check after alpha compositing; it is not a page audit or WCAG certification.
- OKLCH gamut mapping and shade generation are bounded client-side calculations over eleven steps. They add no service request or stored rows.
- Eight-digit CSS hex requires modern CSS implementations. Consumers targeting older browsers should use the packaged color value through a CSS compatibility transform or flatten opacity for that target.

## Costs and affected modules

- No paid cost, new dependency, or migration was introduced.
- Affected files/modules: `resources/js/formiq-colors.js`, `resources/js/formiq-design-systems.js`, `resources/js/formiq-copy.js`, `resources/views/design-systems/edit.blade.php`, `resources/css/app.css`, `TokenValueValidator`, `DesignSystemPresentation`, design-system package import/export, Phase 6 feature/JavaScript tests, and Phase 6 documentation.

## Migration, replacement, and rollback

No schema migration is required. Existing six-digit values remain compatible. Reverting the code does not change existing rows, but any newly saved eight-digit values would be filtered by the former six-digit validator. Before a rollback that removes eight-digit support, export affected systems and convert values to six-digit HEX only when discarding opacity is acceptable; otherwise keep the validator/renderer support until consumers have been migrated. Do not delete token rows or alter immutable snapshots.

## Approval

Phase 6 is authorized by ADR-0004. This ADR accepts the color-value representation only; DS-04 advanced typography and Studio browser review remain in progress.
