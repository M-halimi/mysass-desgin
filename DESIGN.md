# FORMIQ internal design system

**Design direction:** editorial and technical, inspired by professional developer tools and design engineering workspaces. This is the product's own visual language; marketplace systems remain separate licensed products.

The first approved implementation slice maps these specifications into CSS-first Tailwind 4 tokens and reusable Blade components in `resources/css/app.css` and `resources/views/components/ui/`. The current verification state and responsive evidence are tracked in `docs/phases/phase-2-foundation.md`.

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
| border-strong | #858B83 | #6D736C | Form and control boundaries; at least 3:1 against the listed surface |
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
| Light strong border #858B83 on white surface #FFFFFF | 3.49:1 |
| Light strong border #858B83 on canvas #F8F9F7 | 3.30:1 |
| Dark strong border #6D736C on surface #191B19 | 3.56:1 |

These values cover the listed pairs only. Recheck links, status colors, focus indicators, disabled states, and component-specific surfaces when those tokens are selected. Border contrast is not a text contrast measurement.

### Implemented foundation token map

The current implementation is in `resources/css/app.css` using Tailwind CSS 4 `@theme` variables and semantic CSS custom properties. This section records the concrete values used by the first Phase 2 slice:

- Type: self-hosted Noto Sans Variable and Noto Sans Arabic Variable; the UI type scale is 12/13/15/18/24/40 px with 1.5-1.65 body and caption line heights. The variable font weights used by the components are 400/500/600/700.
- Spacing: `--spacing: 0.25rem`, supporting a 4 px base scale through 96 px.
- Radius: control 8 px, card 12 px, panel 16 px, and pill 9999 px.
- Elevation: quiet surface, menu, and dialog shadows are named `--shadow-quiet`, `--shadow-menu`, and `--shadow-dialog`.
- Layout: reading measure 48 rem; application measure 88 rem; breakpoints 48/64/90/120 rem; sidebar 17 rem expanded and 4.5 rem collapsed; top bar 4.25 rem.
- Motion and stacking: 140/190 ms standard durations, reduced-motion override, and sidebar/header/popover/dialog layers 20/30/40/60.
- Control tokens: semantic field, button, card, feedback, focus, and boundary values are used across shared Blade components. Primary buttons use dark ink on lime; keyboard focus is visible.
- Direction: `lang` and `dir` follow the selected English/Arabic preference; directional switch motion and logical CSS properties account for RTL.

The listed component tokens are implementation values for this approved foundation slice. Verify any new product surface against both themes and its real surrounding background before reuse.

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

## Public and workspace UI refinement

The 2026-12-08 approved Phase 2 task 2.8 applies the same visual system to three surfaces: the public product homepage, the first-use workspace dashboard, and the internal component reference. Keep the public page editorial and product-specific, use the dashboard to make the next real action obvious, and keep the reference useful as implementation documentation.

- The display heading token is responsive (`--text-hero: clamp(3rem, 6.4vw, 6rem)`). Use it for the primary public heading and allow French and Arabic text to reflow without fixed-width clipping.
- Sidebar and navigation use dedicated semantic surface tokens. Inverse sections use inverse text and border tokens rather than page-level hard-coded theme overrides.
- Light and dark themes must cover public sections, preview surfaces, and the authenticated workspace. Recalculate contrast against each actual surface when adding color pairs. Current measured pairs for this refinement are: #F0F1ED on #171917 = 15.58:1; #B6BBB3 on #171917 = 9.05:1; #555B54 on #F1F3EF = 6.25:1; #B6BBB3 on #151715 = 9.22:1.
- English and French stay LTR; Arabic sets the document to RTL. Prefer logical CSS properties, mirror directional icons where intended, and isolate code, URLs, palette swatches, and numeric tokens as LTR content.
- Public visual directions and component previews are illustrative. A local preview may change presentation only; do not imply that it saves, audits, exports, or calls AI. The dashboard shows only current routes/actions and labels planned areas as planned.
- Component-reference navigation links to real page sections; code examples are explicitly labeled as examples. The internal route remains limited to local and testing environments.

The refinement uses the existing token/component stack and bundled Alpine instance. It adds no database state or runtime dependency. Remove the page-specific styles and markup to roll back this slice while retaining the Phase 2 foundation tokens and components.
