# ADR-0007: Workspace-backed Design System Studio foundation

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 6 tasks 6.1-6.4 foundational implementation and DS-00 through DS-03 groundwork

## Context

The existing Laravel/Livewire application already has authenticated workspaces, policies, a Tailwind 4 internal UI system, and a public read-only Button Library. The user's Design System Studio brief calls for a native, persisted studio and explicitly requires incremental delivery. A constrained section builder now extends the existing persisted Studio; the complete visual editor, advanced inspectors, recommendation engine, and remaining export targets are still separate milestones.

The user authorized Phase 6 in ADR-0004. This decision records the selected implementation boundary and does not approve production deployment, live payment processing, external providers, or production database changes.

## Decision

- Reuse the normalized `design_systems`, `design_system_themes`, `design_system_tokens`, `design_system_components`, and `design_system_versions` tables as the single persistent source. Do not create a second JSON-only project store.
- Keep the current authenticated application and Laravel conventions. The `studio.*` route family is the user-facing route namespace; older `design-systems.*` links remain compatibility routes.
- Present the routed editor as a route-scoped, full-screen Developer Studio workspace: a narrow activity rail, hierarchical section/component/foundation navigator, central token-driven sample product page, and a properties inspector with Design, Layout, Interact, and read-only Code tabs. Keep the application shell on the library and onboarding screens. The sample page reads existing saved sections and component/token settings; it does not expose a general webpage or arbitrary DOM editor. Preview mode only hides editing chrome.
- Use Livewire for guided project creation and token/component editing, with Alpine only for local preview updates. Persistent editor fields use a 600 ms debounce. Autosaves validate values and use `lock_version` to reject stale writes without creating history snapshots.
- Keep explicit draft saves and published releases as immutable version rows. Restore copies validated snapshot values back into the editable system and records the resulting change.
- Keep theme token JSON import schema-versioned and type-validated. Build ZIP exports from current saved database data, validate the package shape and component-to-token references, sort members, and set stable ZIP entry times for repeatable output.
- Color tokens use the existing value column and are stored as validated six- or eight-digit hexadecimal values. Format parsing and alpha behavior are specified in ADR-0009.
- The modular type scale reuses the existing saved body-size and heading-size tokens; ratio preset behavior and its no-migration tradeoff are specified in ADR-0010.
- Mobile body and heading sizes use validated theme tokens; migration, preview, and CSS-export behavior are specified in ADR-0011.
- Body/heading font weights and stepped/fluid responsive scaling use validated theme tokens; behavior and migration are specified in ADR-0012.
- Stream exports as private, no-store responses to authorized workspace editors. Do not put export files under the public web root or include executable scripts, credentials, or provider output.
- Use the first-party Button/Input/Card definitions currently registered by the Studio as its initial component set. Do not claim that the public Uiverse catalog is a runtime component registry.
- Keep page sections in the existing `design_systems.sections` JSON column. Normalize legacy preset section-name arrays into a bounded registry of supported section types, plain-text titles/copy, three preview variants, visibility flags, and stable identifiers; do not accept user HTML, CSS, or executable template names.
- Save section edits through the design-system update policy and optimistic `lock_version`. Autosaved section edits do not create version rows; explicit draft saves and published releases capture the current section array in the immutable snapshot.
- Include validated `sections.json`, static `sections.css`, and an escaped offline `examples/sections.html` in deterministic exports. The section templates are preview examples and do not create or publish websites.
- Add no frontend framework or Composer/npm dependency. No schema migration was run during this implementation turn.

## Alternatives considered

1. **Use the normalized Eloquent models and existing workspace policies (selected):** preserves tenant keys, relational constraints, and existing Laravel authorization.
2. **Store the entire system in a generic nested JSON document:** rejected because it weakens queryability, theme/token validation, version history, and tenant constraints.
3. **Build a separate React/Vue/Inertia studio:** rejected because it conflicts with the approved Blade/Livewire stack and duplicates the application shell.
4. **Generate ZIP files from UI-submitted values:** rejected because the export must reflect saved data and be independently validated.
5. **Implement the complete visual editor in one change:** rejected because the brief requires incremental milestones and the responsive canvas/sections/intelligence work has separate behavior and verification needs.
6. **Keep the global application navigation around the editor:** rejected for the editor view because it consumes the limited canvas width and differs from the supplied Developer Studio reference. The editor keeps a direct back link to the Studio library; other application routes retain the global navigation.

## Security, accessibility, and performance consequences

- Every project load, write, import, duplicate, delete, publish, and export is resolved through the authenticated current workspace and `DesignSystemPolicy`. Viewer write/export denial and outsider isolation have feature coverage.
- Section types and preview variants use server-side allow-lists; section arrays are limited to 16 entries and bounded text fields. Blade and package HTML escape user-authored section text. No submitted value is interpreted as markup or CSS.
- The sample product page renders escaped saved section text and validated token/component values. The Code tab displays an escaped JSON token snapshot and never accepts or executes user-authored source.
- Token imports accept only supported schema version 1 and known token keys/types/values. User values are not interpreted as HTML, JavaScript, or executable CSS.
- Optimistic lock conflicts prevent a stale editor from overwriting newer state. Export responses use `private, no-store`; generated files are temporary and removed after streaming.
- Current contrast checks composite alpha-bearing sRGB hex token pairs onto their declared background and calculate WCAG relative luminance. This is a token-level check, not an accessibility audit or certification.
- Debounced updates reduce requests while typing. Each accepted autosave still writes the changed data and increments the lock version; load, query, and performance characteristics have not been benchmarked.
- `ZipArchive` is required for package generation. Verify that extension on the production host before deployment.
- A Studio-specific browser responsive review and assistive-technology review remain outstanding. The current editor has a collapsible navigator, responsive token-driven sample page, property tabs, and preview mode, but no browser-based overflow or keyboard evidence has been recorded for it.
- The full-screen visual shell changes no authorization or persistence boundaries. Its body class is limited to the named Studio editor route; a route or layout regression could affect navigation visibility, so browser checks must cover the editor and a neighboring authenticated page before DS-01 is marked verified.

## Costs, dependencies, and affected modules

- No paid service, new package dependency, external network call, or recurring cost was introduced.
- Affected modules: `app/Actions/DesignSystems`, `app/Livewire/DesignSystems`, `app/Http/Controllers/DesignSystemController.php`, `app/Models/DesignSystem*`, the Studio routes and Blade views, Studio JavaScript/CSS, and Phase 6 tests/docs.
- Target persistence remains MySQL. The first Phase 6 schema migration check reported 16 migrations; Phase 5 added 000013 and responsive typography added data migrations 000014/000015, bringing the current local schema to 19 applied migrations. Feature tests run on SQLite; a Studio CRUD/import/export smoke flow against MySQL was not run in this turn.
- Exported files include validated system/token/section JSON, per-theme token JSON, CSS variables, Tailwind CSS 4 `@theme` variables, component CSS and Blade examples, section CSS and an escaped offline section preview, README, `DESIGN.md`/`DESIGN_SYSTEM.md`, usage/license docs, `AGENTS.md`, AI instructions, and a SHA-256 manifest. Additional framework-specific config beyond the tested CSS-first Tailwind 4 output is not claimed.

## Migration, replacement, and rollback

The Phase 6 migrations are additive and define the normalized Studio tables and their foreign keys, indexes, and uniqueness constraints. Responsive typography applied data migrations 000014/000015 to local MySQL only; they inserted missing mobile size, font weight, and scale mode tokens without schema changes. Their no-op `down()` methods preserve user edits. A current `php artisan migrate:status` confirms 19 migrations as `Ran` locally.

Roll back the application slice by reverting its Studio routes, actions, Livewire components, views/assets, tests, and linked documentation as one module. Keep existing migration files and any user data. Do not roll back or drop Studio tables without a verified backup and explicit review of stored systems and immutable version evidence. No production deployment occurred.

## Approval

Phase 6 implementation is authorized by ADR-0004 and the user's 2026-12-08 Studio brief. This ADR accepts the architecture for the first persisted authoring/export slice; it does not mark the broader Design System Studio brief complete.
