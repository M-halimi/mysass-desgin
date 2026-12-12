# ADR-0027: Licensed font catalog and legacy stack compatibility

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-11
- Scope: DS-04 Studio font-family selection and deterministic CSS rendering

## Context

The Studio accepted validated font-family token values, but its options and CSS family names needed to match the bundled fonts and provide clear licensing information. Existing systems may already contain older Noto stack strings, so changing those saved values would create unnecessary data churn and risk changing historical snapshots.

## Decision

- Centralize supported font stacks in a local catalog: bundled Noto Sans Variable, bundled Noto Sans Arabic Variable, system UI, generic serif, and generic monospace.
- Use the exact bundled CSS family names for newly selected Noto fonts.
- Continue accepting the two legacy Noto stack values and normalize them to the bundled family names only in preview and generated CSS. Do not rewrite token rows, imports, or version snapshots.
- Reject font values outside the catalog; do not pass arbitrary user input into CSS.
- Publish the applicable OFL notices and a localized Studio license note.
- Include selected family names in deterministic package output without copying font binaries into ZIPs.

## Alternatives considered

1. **Local allow-list with render-time compatibility mapping (selected):** binds saved tokens to known local or generic families, preserves old data, and avoids network dependencies.
2. **Accept unrestricted CSS font-family strings:** rejected because arbitrary values weaken validation and could make rendering/export behavior unpredictable.
3. **Rewrite all existing saved values to the new names:** rejected because the renderer can preserve compatibility without mutating user data or immutable snapshots.
4. **Bundle font files in every export:** deferred; packages can reference the font names, while licensing and file-size behavior for a distributable binary package can be reviewed separately.
5. **Load fonts from a remote service:** rejected for this slice because it introduces a network dependency, external request/privacy behavior, and runtime availability risk.

## Security, performance, and cost

- Font values resolve through an application-owned catalog before they enter preview or package CSS.
- Legacy mapping is deterministic and does not run arbitrary CSS or fetch remote fonts.
- Font assets are self-hosted; there is no third-party request, paid service, runtime dependency, or added browser request to an external domain.
- The catalog and notice add negligible server work; CSS/package output remains deterministic.

## Dependencies and affected modules

The catalog is shared by token validation, Studio options, presentation CSS, package CSS generation, and local JavaScript preview validation. English, French, and Arabic copy and public third-party notices identify font licensing. No new package or service is introduced.

## Database impact, replacement, and rollback

There is no migration or database write. Existing font token values and historical snapshots remain unchanged. Rollback can remove the catalog option, compatibility mapping, localized picker/license copy, and added notice presentation; retain the font license files while any bundled font assets remain in use. Reverting application code does not require reverting saved token data.

## Verification

- Full Pest: 154 tests / 1216 assertions; Studio authoring/package tests: 31 tests / 331 assertions.
- Scoped PHPStan: 0 errors; JavaScript: 20 tests.
- Pint, PHP syntax across 186 non-vendor files, Blade cache/clear, 12 Studio routes, and Vite production build passed.
- Read-only local MySQL checks confirmed 43 tables and all 31 migrations `Ran`; no write or migration was performed for this slice.
- Studio responsive, keyboard, and screen-reader browser review remains pending.

## Approval boundary

ADR-0004 and ADR-0007 authorize this Phase 6 improvement. This decision does not authorize live scanning/provider work, Phase 9 AI-provider calls, live monitoring, paid services, live payment processing, production database changes, or production deployment.
