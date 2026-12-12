# ADR-0029: Component-mapped contrast feedback

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-11
- Scope: DS-08 Component Lab contrast information
- Related: ADR-0004, ADR-0007, ADR-0014, ADR-0028

## Context

The Design Intelligence panel checks the theme's foreground/background and on-primary/primary pairs. Component token mappings can choose other semantic colors, including separate mobile mappings, so those theme-level checks do not describe the configured button in the active preview.

## Decision

- Report button text contrast from the component's configured `foreground_token` and `background_token`.
- When preview width is at or below the saved mobile breakpoint, use the corresponding mobile token overrides when present.
- Recalculate from the validated local token values as the editor changes, and display the 4.5:1 normal-text threshold.
- Label this as a limited text-color check. Do not claim component conformance, a website audit, or accessibility certification.
- Keep existing theme recommendations unchanged. The component readout is informational and does not apply or save values.

## Alternatives

- Keeping the fixed `color_on_primary`/`color_primary` pair for the Component Lab was rejected because custom component mappings made the displayed ratio misleading.
- Adding new persisted fields or server-generated reports was rejected because the component configuration and token values already contain the needed data.
- Measuring rendered website content or claiming full WCAG conformance is outside this local authoring task and remains unavailable without an independent audit implementation.

## Security, performance, and cost

The calculation reads allow-listed component token keys and locally validated color tokens. It accepts no arbitrary CSS, makes no network request, and has constant work for one foreground/background pair. This adds no dependency, paid service, or provider call. Workspace write authorization is unchanged because the readout does not save state.

## Data, migration, and rollback

No migration, database write, or persistent data is added. Reverting the editor view, Livewire calculation, Alpine helper, translations, styles, tests, and documentation removes the feature without data cleanup.

## Verification and boundaries

Pest verifies the rendered readout follows a non-default component token pair. JavaScript tests verify desktop and mobile mappings produce their respective ratios at the saved breakpoint. The full Pest suite, localization tests, scoped PHPStan, Pint, PHP syntax, Blade cache/clear, route listing, and Vite build passed. Browser review remains pending. This ADR does not close DS-10 browser validation or any Phase 1 scanner gate.
