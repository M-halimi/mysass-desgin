# ADR-0030: Studio component snippet exports

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-11
- Scope: DS-09 component-level Code inspector exports
- Related: ADR-0004, ADR-0007, ADR-0025, ADR-0028, ADR-0029

## Context

The Design Studio Code inspector showed a read-only token snapshot and offered the full deterministic package download. Designers also need a focused, copyable example for a saved Button, Input, or Card without downloading the whole package.

## Decision

- Generate component snippets for the three registered component keys in CSS, Tailwind CSS v4 component-layer CSS, and schema-versioned JSON.
- Build selectors and declarations from static definitions. Resolve desktop and mobile mappings only through registered token namespaces and validated local token values; include the saved, bounded mobile breakpoint.
- Include allow-listed motion effect/duration values and the mapped easing/duration token values. CSS outputs include the corresponding transition, interaction preset, and reduced-motion override.
- Include Input's desktop/mobile focus token in JSON and emit the visible focus outline styles in CSS outputs.
- Render generated text as text and use the existing copy-to-clipboard control. The snippet view is a preview/export action and does not persist edits.
- Require the existing `theme.css` for CSS variables and both `theme.css` and `tailwind-theme.css` for Tailwind CSS v4 variables. Do not emit framework-specific React or Vue code.

## Alternatives

- Keeping only the full ZIP would make a simple component example harder to reuse; the existing package export remains available for complete systems.
- Accepting arbitrary selectors, declarations, or token names would create an injection path and make deterministic output difficult to validate; only the local component registry and safe token values are accepted.
- Adding generated React/Vue components would conflict with the approved Blade/Livewire application architecture and is not required for this component-level output.

## Security, performance, and cost

Component names, CSS selectors, state selectors, and markup comments are fixed application definitions. Token keys, token types, CSS values, motion presets, durations, and breakpoints are validated before generation. The browser receives text through Alpine's text binding; no generated snippet is evaluated. Generation is local and bounded to a few mappings per selected component. No package, provider, paid service, or network call was added.

## Data, migration, and rollback

No migration or persistent database write is required. Exports are derived from the current editor state, including its saved component mappings, tokens, motion settings, and breakpoint. Reverting the Studio view, JavaScript definitions, localized labels, styles, tests, this ADR, and its handover removes the feature without data cleanup. Keep existing migrations and user data intact.

## Verification and boundaries

The component export JavaScript test covers CSS, Tailwind CSS v4, JSON, responsive mappings, input focus tokens, safe-token rejection, motion presets, and reduced motion. Feature tests verify the Code inspector markup and copy target; localization tests cover EN/FR/AR labels.

The full local suite passed 159 Pest tests / 1,270 assertions and 26 JavaScript tests. Focused Studio authoring/package tests passed 36 / 385. Scoped PHPStan reported zero errors; Pint, PHP syntax (391 non-vendor files), Blade cache/clear, 12 Studio routes, Vite production build, and `git diff --check` passed. The local MySQL `formiq` schema was checked read-only: 43 tables and 32 applied migrations. No migration or MySQL write was made for this increment. Studio browser, keyboard, and screen-reader review remains pending; this ADR does not close DS-01 or DS-10.
