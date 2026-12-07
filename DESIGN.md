# FORMIQ internal design system

**Design direction:** editorial and technical, inspired by professional developer tools and design engineering workspaces. This is the product's own visual language; marketplace systems remain separate licensed products.

## Visual principles

- Calm neutral surfaces, graphite text, and a single selective lime accent.
- Put the strongest visual emphasis on the next useful action and on evidence that explains a finding.
- Use compact data tables where users compare measurements; use open spacing on marketing pages.
- Prefer borders and surface contrast to heavy shadows. Motion is short and purposeful.
- Keep screens product-specific. No generic dashboard card grid or decorative statistics.

## Foundational semantic tokens

| Token | Light value | Dark value | Use |
|---|---|---|---|
| canvas | #F8F9F7 | #101110 | Main application/page background |
| surface | #FFFFFF | #191B19 | Menus, panels, editor surfaces |
| text-primary | #171817 | #F0F1ED | Main content |
| text-muted | #555B54 | #B6BBB3 | Secondary labels; retain readable contrast |
| border-subtle | #E3E5E0 | #30332F | Grouping and nonessential dividers |
| accent | #D9FC79 | #D9FC79 | Small highlights and primary action fill |
| accent-foreground | #171817 | #171817 | Text/icons over the lime accent |

Use dark text over the lime accent; do not use pale text over it. The accent must not be the only signal for state. For meaningful control boundaries, use a stronger border token than border-subtle. Validate every semantic text, status, and focus color against its actual surface before release. The palette above is a starting palette, not a claim that every combination passes WCAG.

### Base contrast measurements

Using the WCAG relative-luminance contrast calculation, these initial foreground/background pairs measure:

| Pair | Contrast |
|---|---:|
| Light primary text #171817 on canvas #F8F9F7 | 16.86:1 |
| Light muted text #555B54 on white surface #FFFFFF | 6.98:1 |
| Accent foreground #171817 on accent #D9FC79 | 15.39:1 |
| Dark primary text #F0F1ED on canvas #101110 | 16.68:1 |
| Dark muted text #B6BBB3 on surface #191B19 | 8.87:1 |

These values cover the listed pairs only. Recheck links, status colors, focus indicators, disabled states, and component-specific surfaces when those tokens are selected. Border contrast is not a text contrast measurement.

Centralize colors, typography, spacing, radii, shadows, and breakpoints in the Tailwind 4 CSS-first theme and CSS custom properties. Components consume semantic names rather than raw hex values.

## Type and language

- Self-host fonts with an open license after checking the actual font files and license notices.
- Initial pairing: Noto Sans for Latin UI and Noto Sans Arabic as the Arabic fallback/primary. Verify glyph coverage for Arabic, French accents, punctuation, and numerals before selecting packaged files.
- Use a restrained scale around 12/14/16/20/24/32/48 px; reserve display sizes for marketing headings and product titles.
- Body copy uses comfortable line length and line height; labels and table metadata remain legible at 12-14 px.
- Set lang and dir from the active locale. Arabic pages use RTL direction and mirrored directional affordances, while logos, code samples, URLs, and numeric tokens preserve their natural direction.
- Format dates, numbers, and MAD/USD according to locale. Never concatenate translated strings around dynamic values.

## Layout and interaction

- Marketing content: centered readable measure with generous section spacing and responsive editorial layouts.
- Authenticated shell: collapsible grouped sidebar, workspace switcher, command palette, breadcrumbs, notification entry, theme/language selectors, and mobile drawer.
- Studio desktop layout: 240 px token/component rail, fluid preview canvas, and approximately 320 px properties panel. At tablet and mobile widths, panels become navigable drawers or stacked sections with the preview remaining reachable.
- Spacing scale: 4, 8, 12, 16, 24, 32, 48, 64, 96 px.
- Radius scale: 4, 8, 12, and 16 px; reserve pill shapes for compact status badges.
- Motion: short transitions around 120-200 ms; honor prefers-reduced-motion and avoid animation that delays task completion.
- All controls have keyboard access, visible focus, labelled inputs, useful validation, and loading/disabled states. Dropdowns and dialogs restore focus correctly.

## Component contracts

Document every shared component and its variants in a component showcase. The minimum set is buttons, links, text fields, selects, checkboxes, badges, alerts, dialogs, menus, tabs, tables, pagination, breadcrumbs, empty states, toasts, theme controls, and navigation.

Every component states its supported size, tone, icon placement, loading/disabled behavior, keyboard behavior, and semantic HTML. Do not communicate severity by color alone. Use a consistent licensed icon set or internal SVG components; no emoji navigation.

Design Studio previews support default, hover, active, focus, disabled, loading, error, and success states. Alpine handles local sliders, color pickers, tabs, and preview toggles. Livewire persists validated drafts and versions only when the user commits a change.

## Screens and evidence

- Audit screens show score categories, counts of passed/failed/unavailable checks, issue severity, confidence, affected page, measured values, and evidence thumbnails.
- Never label illustrative product screenshots as a real audit. Every public demo is visibly marked as a sample.
- Empty states explain the next available action. Dashboard figures come from persisted records.
- Keep long page content and large measurement payloads out of Livewire component state; paginate and lazy-load.

