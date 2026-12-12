# Change log

## 2026-12-12 - Phase 12 verification and deployment preparation

- Aligned GitHub Actions PHP with the app's `^8.4` requirement and gave the full PHPStan CI check a 1G memory limit. Full PHPStan now passes with 0 errors; fixed underlying port validation, workspace cast/relationship typing, and unused Project factory typing.
- Changed `.env.example` to use the approved database queue by default. Added a conditional Hostinger deployment runbook and marked host/production checks as not run.
- Verification: `composer ci:check` passed (Pint, 165 Pest tests / 1364 assertions, PHPStan 0); Composer validation and platform requirements passed; 28 Node tests; 191 PHP syntax checks; 101 routes; route/event/view cache rehearsal; Vite build. Studio browser review and host readiness remain unverified.
- No migration, MySQL write, production change, or deployment occurred. See ADR-0033 and the Phase 12 report.

## 2026-12-12 - Studio component states and variants

- Added independent local Button/Input/Card interaction-state previews and persistent allow-listed variants in existing component configuration JSON. Variants survive saves, snapshots, restores, duplication, and deterministic package/snippet exports; legacy values use registry defaults.
- No migration or MySQL write was required. Production databases, providers, live payments, and deployment were not accessed.
- Verification: full Pest 165 tests / 1364 assertions; focused Studio authoring/package 38 / 427; JavaScript 28 tests; full-project PHPStan 0 errors; Pint and PHP syntax; Blade cache/clear; Vite production build.
- Studio visual/responsive/keyboard/screen-reader review remains pending. See ADR-0032 and `docs/handover/2026-12-12-phase-6-component-states-and-variants.md`.

## 2026-12-11 - Studio component snippet exports

- Added copyable CSS, Tailwind CSS v4, and schema-versioned JSON output for registered Button/Input/Card components. Exports follow validated desktop/mobile token mappings, the saved breakpoint, input focus mappings, allow-listed motion presets, and reduced-motion behavior.
- No migration, MySQL write, dependency, or provider call was required. The local MySQL schema was checked read-only.
- Verification: full Pest 159 tests / 1270 assertions; focused Studio authoring/package 36 / 385; JavaScript 26; scoped PHPStan 0 errors; Pint; PHP syntax 391 non-vendor files; Blade cache/clear; 12 Studio routes; Vite production build.
- Browser review remains pending. See ADR-0030 and `docs/handover/2026-12-11-phase-6-component-snippet-exports.md`.

## 2026-12-11 - Component-mapped contrast feedback

- The Studio Component Lab now calculates button text contrast from the selected desktop or mobile foreground/background tokens. It updates with the responsive preview and clearly limits the result to text-color contrast rather than claiming a full accessibility audit.
- Replaced short-form inline PHP assignments in the Studio Blade view with explicit blocks after a clean view-cache rebuild exposed malformed compiled output. No database schema or data changed.
- Verification: full Pest 159 tests / 1266 assertions; Studio authoring/package 36 / 381; JavaScript 24; scoped PHPStan 0; Pint; PHP syntax 187 files; Blade cache/clear; 12 Studio routes; Vite build; read-only local MySQL (43 tables, 32 migrations).
- See ADR-0029 and `docs/handover/2026-12-11-phase-6-component-contrast.md`.

## 2026-12-11 - Developer Studio reference layout follow-up

- Added the reference's icon activity rail, hierarchical section/component navigator, tabbed properties inspector, and focused preview mode to the routed Studio editor.
- Replaced the generic preview stack with a token-driven sample product page. It uses the current saved theme and component settings, displays saved hero/features/other structured sections, and keeps the Code tab read-only with escaped token JSON.
- No database or schema change. Browser, keyboard, accessibility, and responsive review were not run; DS-01 remains IN_PROGRESS. See `docs/handover/2026-12-11-phase-6-developer-studio-shell.md`.

## 2026-12-11 - Component motion presets and saved responsive breakpoint

- Added allow-listed per-component `none`, `lift`, and `press` motion presets with semantic duration tokens and reduced-motion handling.
- Added an editable 480-1024px mobile breakpoint with a 768px default for existing systems. Studio previews, mobile mappings/type behavior, snapshots, undo/redo, duplicate/restore, and deterministic package CSS/docs use the same saved value.
- The breakpoint uses existing design-system settings JSON. Motion migration 000028 adds nullable component motion JSON without backfill and was applied only to local development MySQL. No production schema, dependency, provider, or live payment was changed.
- Added a navigator link to saved version history after the full regression suite exposed the missing route anchor.
- Verification: full Pest 158 tests / 1259 assertions; Studio authoring/package 35 / 374; JavaScript 22; scoped PHPStan 0; Pint; PHP syntax 187 files; Blade cache/clear; 12 Studio routes; Vite build; read-only MySQL check (43 tables, 32 migrations). Browser review remains pending.
- See ADR-0028 and `docs/handover/2026-12-11-phase-6-motion-responsive-breakpoint.md`.

## 2026-12-11 - Developer Studio editor shell

- Reworked the routed design-system editor into a full-screen IDE-style workspace based on the supplied reference: a compact project toolbar, grouped left navigator, center preview canvas, right properties inspector, and bottom status strip. Existing Livewire theme, undo/redo, import, publish, version, and export controls remain connected to saved design-system data.
- The shell is scoped only to the Studio editor route. It does not add arbitrary webpage editing or change the product into a site builder. No migration, explicit database operation, dependency, or external request was added; existing edit actions still persist through the current application.
- Browser, keyboard, accessibility, and responsive review were not run. See `docs/handover/2026-12-11-phase-6-developer-studio-shell.md`.

## 2026-12-11 - Design Studio font catalog and legacy compatibility

- Added a localized, allow-listed font picker for the bundled Noto Sans and Noto Sans Arabic variable families, system UI, serif, and monospace stacks. Legacy Noto stack values continue to render through known bundled family names without rewriting stored token values.
- Added public OFL notices and a localized license note. Deterministic exports refer to font names but do not bundle font binaries. No migration, database write, dependency, or runtime font request was added.
- Verification: full Pest 154 tests / 1216 assertions; Studio authoring/package 31 / 331; scoped PHPStan 0; JavaScript 20 tests; Pint; 186-file PHP syntax; Blade cache; 12 Studio routes; Vite build; read-only MySQL check (43 tables, 31 migrations) passed. Studio browser review remains pending.
- See ADR-0027 and `docs/handover/2026-12-11-phase-6-font-catalog.md`.

## 2026-12-09 - Design Studio responsive preview width

- Added a 320-1440px local viewport width control and 375/768/1280px mobile/tablet/desktop presets to the Studio component preview.
- Registered mobile component token mappings and stepped mobile typography now follow preview widths at or below the fixed 48rem threshold. Width selection is local, numeric, bounded, and does not persist or send a Livewire request.
- No migration, database write, or dependency was added. Browser visual and keyboard review remains pending.
- Verification: full Pest 152 tests / 1203 assertions; JavaScript 18 tests; Pint; 185-file PHP syntax check; Blade cache, 12 Studio routes, Vite build passed. Scoped PHPStan not rerun because PHP source did not change.
- See ADR-0026 and `docs/handover/2026-12-09-phase-6-responsive-preview-width.md`.

## 2026-12-09 - Design Studio mobile component token mappings

- Added sparse mobile token mappings for allow-listed Button/Input/Card component fields. Values must reference semantic tokens in the matching category; empty mappings inherit desktop settings.
- Added the nullable JSON mapping column to existing component records with no data backfill. The Studio preview applies mappings in mobile mode, and deterministic package CSS emits fixed 48rem media rules.
- Local MySQL migration 000027 applied; schema now has 31 migrations and 43 tables. A rollback-only MySQL smoke covered saving, duplication, and mobile CSS output without leaving records.
- Verification: full Pest 152 tests / 1203 assertions; Studio authoring/package 29 / 318; scoped PHPStan 0; JavaScript 17 tests; Pint, 385-file PHP lint, Blade cache, 12 Studio routes, Node syntax checks, Vite build, and MySQL smoke passed. Full Studio HTTP request-flow and browser review remain pending.
- See ADR-0025 and `docs/handover/2026-12-09-phase-6-mobile-component-mappings.md`.

## 2026-12-09 - Design Studio primitive and semantic token layers

- Added primitive token source rows and semantic references in the existing theme-token table. Legacy themes are backfilled additively without overwriting existing semantic values; same-theme, token-type, and category checks guard references.
- Added primitive-aware editing, semantic alias preview and CSS output, validated import/export reference metadata, duplication, and backward-compatible snapshot restore behavior. Component mappings remain semantic.
- Local MySQL migrations 000025/000026 were applied; the database now has 30 migrations, 43 tables, and 264 design-system tokens (132 per layer) with zero invalid references. A rollback-only MySQL action smoke covered create/save/relink/duplicate/package CSS alias.
- Verification: full Pest 150 tests; scoped Studio PHPStan 0 errors; JavaScript 16 tests; Pint, 384-file PHP lint, Blade cache, 12 Studio routes, Node syntax checks, Vite build, and MySQL integrity checks passed. Studio browser review and full HTTP request-flow smoke remain pending.
- See ADR-0024 and `docs/handover/2026-12-09-phase-6-token-layers.md`.

## 2026-12-09 - Design Studio bounded undo and redo

- Added accessible, localized Undo/Redo controls for saved editor name, description, token, and component edits. Server-locked history retains up to 20 steps and saves through existing workspace authorization and optimistic locking; section edits and explicit version restores remain separate.
- No database migration or MySQL write was required. Tests verify undo/redo persistence, history limit, conflict preservation, and no implicit version rows.
- Verification: full Pest 145 tests/1149 assertions; Studio authoring 16/156; JavaScript 16 tests; editor PHPStan 0 errors; Pint, 382-file PHP lint, Blade cache, 12 Studio routes, Vite build, and local MySQL migration status passed. Browser review remains pending.
- See ADR-0023 and the Phase 6 undo/redo handover.

## 2026-12-09 - Marketplace fulfillment and Admin security-event log

- Completed Phase 7.2 private marketplace fulfillment: versioned immutable license terms, private ZIP uploads, customer hash acceptance, free no-charge entitlement, offline-reviewed premium orders, workspace-authorized download streaming, and customer/admin download-request history.
- Added Phase 7.3 `/admin/security-events` with additive migration 000024. It records selected successful membership, feature flag, marketplace/package, and billing changes inside their state transactions; metadata is bounded and the event model blocks Eloquent mutation/deletion. Denied attempts and tamper-proof forensic storage are not included.
- Local MySQL 8.4.3 now reports 28 migrations and 43 tables. The security-event schema was applied without backfill; transactional write smoke rolled back to zero rows.
- Verification: full Pest 142 tests/1125 assertions; focused security/admin 17/139; marketplace/billing 22/259; changed-scope PHPStan 0 errors; Pint, 204-file PHP lint, Blade cache, 32 admin routes, Vite build, 15 JavaScript tests, MySQL verification, and `git diff --check` pass. Full-project PHPStan retains 16 existing findings; browser review remains pending.
- See ADR-0021/0022 and the Phase 7.2/7.3 reports.

## 2026-12-09 - Admin platform settings and failed-job visibility

- Added `/admin/platform` with runtime settings, boolean-only external credential presence, and six named feature flags. Only local marketplace catalog and compliance can be toggled; scanning, AI-provider calls, live payments, and visual monitoring are hard-locked off.
- Added an append-only platform activity record for feature changes and additive migration 000021. The local MySQL migration added two tables and six default flag rows.
- Added a read-only failed-jobs page that selects UUID/connection/queue/time only; payloads and exception text are excluded.
- Added English/French/Arabic interface strings and tests for authorization, feature enforcement, localization, audit metadata, and failed-job data privacy.
- Verification: full Pest 129 tests/950 assertions; platform settings 7/40; focused Admin application PHPStan 0; full-project PHPStan remains at 16 existing findings; Pint, 343-file PHP lint, 24 admin routes, Blade cache, Vite build, local MySQL 25 migrations/30 tables, and `git diff --check` pass.
- See ADR-0019 and `docs/handover/2026-12-09-admin-platform-flags.md`.

## 2026-12-09 - Admin membership bulk actions

- Added bulk workspace-membership role changes/removals to the Admin Control Center, limited to 50 selected memberships per request.
- The transaction locks and validates the full selection before writing, rejects a batch containing any workspace owner without partial changes, and logs each affected membership. Removal repairs each affected user's current-workspace pointer.
- Updated English, French, and Arabic labels plus the confirmation dialog. No migration, MySQL write, external service, or payment feature was added.
- Verification: full Pest 122 tests/908 assertions; admin scope 8/71; Admin Control Center PHPStan 0 errors; full-project PHPStan remains at 16 unrelated findings; Pint, 334 PHP lint, 21 admin routes, Blade cache, Vite build, and `git diff --check` pass.
- See ADR-0018 and `docs/handover/2026-12-09-admin-bulk-permissions.md`.

## 2026-12-08 - Phase 7 Admin Control Center first slice

- Added `/admin` with actual database counts, `/admin/activity` with filters/pagination over existing workspace and marketplace activity, and searchable/paginated user and workspace directories with read-only details.
- Added `/admin/permissions` for role changes and membership removal on non-owner workspace memberships. Mutations are transactional, owner changes/removal remain protected, active-workspace pointers are repaired, and actions are recorded in workspace activity.
- Reused the verified `FORMIQ_ADMIN_EMAILS` allowlist through a shared deny-by-default `access-admin` Gate; there is no UI for changing the allowlist. No migration, dependency, MySQL write, production change, payment, or scan was added.
- Verification: full Pest 121 tests/892 assertions; admin 7/55; scoped PHPStan 0; global Pint; 334 PHP lint; 20 admin routes; Blade cache; Vite build; `git diff --check`. Full-project PHPStan retains 16 unrelated findings; browser review is pending.
- See ADR-0018 and the Admin Control Center handover. Phase 7.3 remains IN_PROGRESS.

## 2026-12-08 - Phase 8 local compliance comparison

- Added deterministic local comparison profiles and immutable results for saved tokens versus pasted token exports/local fixtures across color, typography, spacing, radius, and component configuration.
- Added additive migrations 000019/000020, workspace-scoped private JSON output, and honest no-scan/no-capture/no-certification labels. Rollback-isolated MySQL inserts left both new tables empty; no production database or external site was accessed.
- See ADR-0017, the Phase 8 report, and the Phase 8 handover.

## 2026-12-08 - Marketplace administration foundation

- Added a deny-by-default verified-email allowlist for marketplace platform administration, with route and controller Gate checks.
- Added category/product administration, structured JSON validation, immutable product releases, state-guarded archive/delete, and bounded activity records. Seeded AXIS/PURE/NASS demonstrations remain read-only.
- Added additive migration 000018 for administrator activity. At that milestone local MySQL reported 26 tables and all 22 migrations applied; later Phase 8 added two compliance tables. No production database, paid service, payment provider, or live checkout was used.
- Verification at that milestone: full Pest 104 tests/751 assertions; marketplace scope 11/112; direct Node tests 17/17; focused PHPStan 0; Pint, PHP lint (305 files), 11 marketplace-admin routes, Blade cache, Vite build, and `git diff --check` passed. See current totals in `TESTING.md`.
- See ADR-0016, the Phase 7 report, and the Phase 7 marketplace handover.

## 2026-12-08 - Curated marketplace catalog and demonstration systems

- Added database-backed marketplace categories, published products, immutable product-version snapshots, search/filter/sort pages, product details, and structured interactive previews.
- Added original AXIS SaaS/dashboard, PURE beauty-commerce, and NASS Arabic RTL/business demonstrations with real token sets, component definitions, documentation, and version-one catalog records.
- Added private per-user favorites and links to the user's existing Design Studio. Marketplace routes require verified authentication; drafts do not appear.
- Added additive migrations 000016/000017 and seeded only local curated catalog rows. At that milestone the local MySQL `formiq` schema had 25 tables and 21 applied migrations. No customer purchase, license grant, entitlement, or download records were written.
- No live payment, licensed download, multi-vendor publishing, external provider, or production database access was enabled. Browser visual review remains pending.
- See ADR-0015, the Phase 7 report, and the Phase 7 handover.

## 2026-12-08 - Local actionable contrast recommendations

- Added local body text/background and button label/button recommendations below 4.5:1. The Studio compares opaque black and white and suggests the higher-contrast token.
- Preview overlays affect only the canvas and contrast specimen. Apply rechecks the current theme, requires workspace update authorization, validates and saves the color through the existing autosave path, and creates no version. Dismissals are scoped to the user's current system/theme session.
- No AI provider, database migration, or MySQL write was added. Tests cover rule output, preview isolation, persistence, version history, authorization, session dismissal, and localized copy.
- See ADR-0014 and the Phase 6 recommendation verification.

## 2026-12-08 - Shared component registry and Button Library integration

- Centralized Button/Input/Card field categories, defaults, variants, and interaction states. Studio controls, save validation, and package export now use the same definitions.
- Connected Studio to the static public Button Library with a small pinned-snapshot summary. Deterministic packages include `component-registry.json`, metadata for all 1,231 entries in `button-library.json`, source attribution, and the MIT notice; community snippets are excluded.
- No table, migration, or MySQL data changed. Focused feature coverage verifies editor integration, full metadata export, attribution, snippet exclusion, and package hashes.
- See ADR-0013 and the Phase 6 shared-registry handover.

## 2026-12-08 - Design Studio font weight and fluid type

- Added fixed-list body/heading font-weight controls and a saved responsive scale mode. Stepped mode keeps the 48rem breakpoint; fluid mode generates bounded `clamp()` CSS from saved mobile and desktop sizes and uses container-width interpolation in the Studio preview.
- Added migration 000015 to backfill body/heading weights and the stepped mode for existing themes. It is idempotent and its no-op `down()` preserves edited values. Applied it to local MySQL only; it added three tokens to the existing theme and changed no schema.
- Package examples now consume body/heading weight variables. Tests cover saving, invalid value rejection, migration repeatability/rollback preservation, fluid CSS formulas, and locale copy.
- Verification: full Pest suite passed 88 tests / 589 assertions; JavaScript tests passed 13/13; scoped PHPStan passed with 0 errors; Pint, PHP lint (122 files), Blade cache, 12 Studio routes, Vite build, and MySQL checks passed. Studio browser review remains pending; no production database was touched.
- See ADR-0012 and the font-weight/fluid-type handover.

## 2026-12-08 - Design Studio responsive typography

- Added editable mobile body/heading size tokens to the typography lab, localized their labels, and connected the fields to the validated live preview. Selecting the mobile preview applies those values to the component and section specimens.
- Added an idempotent data migration that derives mobile sizes from each theme's saved body/heading sizes without replacing existing mobile values. Applied migration 000014 to the local MySQL `formiq` database; it added two token rows for the existing theme. No table or column changed.
- Exported CSS now maps mobile values to the base typography variables below 48rem. Tests cover persistence, backfill repeatability, rollback preservation, responsive package CSS, and locale coverage.
- Verification: full Pest suite passed 86 tests / 564 assertions; JavaScript tests passed 13/13; scoped PHPStan passed with 0 errors; Pint, PHP lint (121 files), Blade cache, 12 Studio routes, Vite build, and local MySQL migration/count checks passed. Studio browser review remains pending; no production database was touched.
- See ADR-0011 and the responsive-typography handover.

## 2026-12-08 - Design Studio modular typography scale

- Added seven bounded type-scale ratio presets, a responsive H1/H2/H3/body/caption specimen, and real-time local size updates. Choosing a ratio updates the existing heading-size token; both body and heading values persist and flow through the current CSS/JSON export paths.
- No token schema, database migration, dependency, or extra saved ratio field was added. Existing systems derive their displayed ratio from current saved sizes.
- Verification at that increment: full Pest suite passed 85 tests / 553 assertions; JavaScript tests passed 12/12; focused Design Studio PHPStan passed with 0 errors; Vite build, Blade cache, route list, and localization checks passed. Studio browser review remains pending.
- See ADR-0010 and the Phase 6 modular-typography handover.

## 2026-12-08 - Design Studio color and alpha controls

- Added an accessible color workbench for HEX, RGB/RGBA, HSL, and OKLCH entry, opacity editing, and 11 generated OKLCH shades. Color text is parsed into canonical `#RRGGBB` or `#RRGGBBAA` before it updates the saved token; generated shades retain the selected alpha.
- Extended token validation, live previews, contrast compositing, imports, and deterministic CSS exports for eight-digit HEX values. Existing values remain unchanged and no database migration or dependency was added.
- Verification: full Pest suite passed 84 tests / 549 assertions; JavaScript tests passed 11/11; focused PHPStan passed with 0 errors; Pint, Blade cache, route listing, and Vite build passed. Local MySQL checks were read-only; no Studio writes were made. Responsive browser review remains pending.
- See ADR-0009 and the Phase 6 color-workbench handover.

## 2026-12-08 - Design Studio section builder

- Added an allow-listed, workspace-authorized section builder with legacy preset normalization, editable titles/copy, preview styles/visibility, reorder and remove controls, and optimistic lock-version saves. The data remains in the existing `design_systems.sections` JSON column; no migration or dependency was added.
- Added validated `sections.json`, static `sections.css`, and escaped `examples/sections.html` to deterministic design-system exports. Section examples do not publish a website or run user-authored markup.
- Verification: full Pest suite passed 83 tests / 540 assertions; focused Studio/section/export tests passed 24 / 257; changed-scope PHPStan passed with 0 errors; Pint and Vite production build passed. Studio browser responsive/keyboard review remains pending. MySQL was checked read-only; no section data was written.
- See ADR-0007, the Phase 6 report, and the section-builder handover.

## 2026-12-08 - Phase 5 saved design-system reports

- Added immutable, schema-versioned reports backed by actual saved design-system records, workspace-scoped history, and authorized private JSON/HTML downloads. Each output clearly says that website scanning, compliance assessment, and accessibility certification were not performed.
- Added migration 000013 and applied it to local MySQL only. The rollback-isolated MySQL smoke read 1 theme, 28 tokens, and 3 components from the saved design system, then confirmed the report insert was rolled back; no report rows remain.
- Restored the intended Laragon MySQL 8.4.3 process after a later connection-refused check found it stopped. Read-only connection and migration checks now pass; the separate MySQL80 8.0 service was left stopped.
- Focused report tests passed (6 tests / 77 assertions), report PHPStan passed (0 errors), Pint, PHP lint (117 files), Composer validation, four report routes, Blade cache, and Vite build passed. The full Pest suite has two Settings route empty-body failures; full-project PHPStan has 20 findings outside the report scope. Browser visual review and production verification remain pending.
- See ADR-0008, the Phase 5 report, and the 2026-12-08 Phase 5 handover.

## 2026-12-08 - Design System Studio foundational slice

- Added workspace-backed Design Studio routes, project dashboard and guided preset onboarding, normalized themes/tokens/components, and a Livewire authoring view with debounced autosave and optimistic conflict checks.
- Added immutable draft/published snapshots, validated schema-versioned token JSON import, and deterministic ZIP export generated from saved data. The initial archive contained system/token JSON, CSS custom properties, a manifest, and README; it was expanded to package format v2 in the follow-up above.
- Recorded the architecture in ADR-0007 and mapped implementation/remaining work to Phase 6 tasks and DS-00 through DS-10. The full responsive editor, section builder, advanced color/typography, recommendations, and additional export formats remain in progress.
- Full Pest, Pint, PHP lint, Composer validation, Blade cache, route, and Vite build checks passed. Studio-focused PHPStan passed; full-project PHPStan still has unrelated findings. No migration was run in this turn; the read-only local MySQL migration status reports all 16 migrations as `Ran`. No production database or deployment was used.

## 2026-12-08 - Design Studio export and workspace follow-up

- Expanded the deterministic saved-data package to format v2 with structured token JSON, theme CSS, Tailwind 4 aliases, reusable Button/Input/Card Blade and CSS examples, offline preview, usage/design/license docs, AI instructions, and SHA-256 file hashes.
- Added a desktop tools/preview/inspector layout, collapsible navigation rail, lab anchors, and a mobile properties dialog with focus return.
- Verified the full suite (73 tests, 429 assertions), Pint, 110 PHP files, Composer validation, Blade cache, 12 Studio routes, Studio-scoped PHPStan, and Vite production build.
- Studio browser review remains pending because local Chrome launch failed with Windows access denied for Crashpad/Mojo. MySQL was inspected read-only: all 16 migrations are applied; a Studio CRUD/import/export request flow against MySQL has not been run.

## 2026-12-08 - Local MySQL 1045 recovery

- Resolved the local `formiq` account/password mismatch that made login and migration-status requests fail with SQLSTATE 1045. No registration-code change was needed.
- Read-only verification now connects to MySQL 8.4.3 at `127.0.0.1:3306`; all 16 migrations show `Ran`, and the registration/login routes are present. Earlier rollback-isolated MySQL authentication/workspace smoke checks are recorded in `TESTING.md`.
- No secret was added to source control, no local rows were changed in this verification, and no production database was accessed. See `docs/handover/2026-12-08-mysql-1045-resolution.md`.

## 2026-12-08 - Phase 6 MySQL migration recovery

- Fixed MySQL migration retries for the design-system token table. Laravel-generated names exceeded MySQL's 64-character index/constraint identifier limit; the affected names are now explicitly shortened.
- Migration 000010 can resume the existing partially created token table and add missing schema pieces without dropping rows. Migrations 000010-000012 now run successfully on local MySQL.
- Verified migration status and the token, component, and version table structures, indexes, and foreign keys. No production database or existing product rows were changed.

## 2026-12-08 - Local registration verification

- Clarified the verification notice in local development and added a temporary signed link for the currently authenticated account so local signup can continue without outbound email.
- The shortcut is rendered only when `APP_ENV=local`; production still requires the normal emailed verification link. English, French, and Arabic labels are included.
- No database or mail-provider settings were changed. The browser flow remains pending review; see `docs/handover/2026-12-08-local-verification-flow.md`.

## 2026-12-08 - Homepage motion polish

- Added a gentle floating motion to the illustrative hero preview, scroll-triggered reveals for capability/workflow/library cards, and restrained card/icon hover feedback.
- Uses CSS and the browser's IntersectionObserver only. Reduced-motion preferences keep all content visible and disable animation; no dependency, database change, or service activation was added.
- New animation changes are pending responsive browser review; see `docs/handover/2026-12-08-homepage-motion.md`.

## 2026-12-08 - Public Uiverse button catalog

- Added `/buttons`, a public catalog containing a pinned snapshot of 1,231 official Uiverse button snippets, with search, tag filters, pagination, isolated previews, code copy, creator links, and MIT notices.
- Added an offline importer and pinned-source manifest. Normal page requests do not fetch Uiverse; no database migration or new package dependency was added.
- Added an isolated preview stylesheet and restrictive preview response headers. Production deployment was not performed.
- Recorded the user-approved scope, security boundaries, verification evidence, and rollback in ADR-0005 and the Phase 6 task report.

## 2026-12-07 - Phase 0 architecture

- Inspected the workspace: it was empty and had no Git metadata or Laravel application.
- Recorded local PHP, Composer, Node, npm, and PHP extension state without reading environment secrets.
- Verified the requested framework and runtime versions against current package-maintainer and official documentation.
- Added the proposed modular monolith architecture, route families, directory structure, dependency map, logical MySQL ERD, internal design system, security threat model, shared-hosting feasibility assessment, cost model, and approval-gated roadmap.
- Put external browser-provider SSRF capability at the first implementation gate.
- No Laravel app, dependency, integration, migration, or test was created or run.

## 2026-12-07 - Phase 1 approval and governance

- User approved Phase 1 only and required preservation of the original Phase 0-12 roadmap.
- Added persistent project status, numbered tasks, testing plan, known issues, ADR and phase/handover records.
- Began Task 1.1. Git baseline and Phase 1 branch are pending completion of secret scanning.
- No paid provider or external service was activated.
- Secret scan found no matching credential values in workspace files. Git initialization succeeded, but ownership protection prevented staging/commit/tag/branch creation; see KNOWN_ISSUES.md.

## 2026-12-07 - Phase 1 Task 1.1 baseline recovery

- Verified baseline commit `50a8a5890ef06e03686253cb662e4cf5503062ba`, tag `phase-0-baseline`, and branch `phase/1-browser-provider-poc`.
- Updated README.md to describe the current documentation-only repository and approved Phase 1 boundary.
- Added repository-wide LF text normalization in `.gitattributes` and removed existing extra blank lines at EOF reported by `git show --check`.
- Recorded that the Windows terminal helper issue is resolved after the diagnostic commands completed with exit code 0.
- Updated project status, task tracker, known issues, and Phase 1 handover. No global Git settings, paid services, external credentials, or application code were changed.

## 2026-12-07 - Phase 1 Task 1.2 provider comparison

- Compared current official documentation and pricing for Cloudflare Browser Run and Browserbase; recorded evidence and limitations in `docs/phases/phase-1-browser-provider-comparison.md`.
- Verified Task 1.2 as desk research only. No provider was selected and no capture fidelity, latency, timeout, cost, privacy contract, or SSRF behavior was claimed as tested.
- Started Task 1.3, the isolated provider-independent browser PoC. No vendor credentials, paid services, or Laravel application code were added.

## 2026-12-07 - Phase 1 Task 1.3 local harness checkpoint

- Added a provider-neutral request/result contract, capture coordinator, and fixture-only adapter under `tools/browser-poc/`.
- The local harness makes no browser or network requests and clearly rejects fixture results that claim to contain a real screenshot. It does not satisfy the live capture requirement.
- Seven Node.js contract tests passed with `node --test --test-isolation=none tools/browser-poc/test/*.test.mjs`; syntax checks, fixture demo, and `git diff --check` passed.
- Marked Tasks 1.3-1.8 BLOCKED because provider credentials and an enforceable/testable DNS/IP egress boundary are unavailable. No live captures or SSRF tests were performed.

## 2026-12-07 - Phase 1 security architecture and local policy fixtures

- Documented provider-independent browser scanning security architecture, threat model, provider decision framework, and Phase 1 readiness; added proposed ADR-0002 for an independently controlled egress boundary. No provider selected and no infrastructure provisioned.
- Added a deterministic, local-only SSRF policy fixture model and ten tests for private/reserved IPv4, IPv4/IPv6 loopback and link-local, private redirects, mixed DNS answers, DNS rebinding simulation, invalid schemes, WebSocket schemes, common subresources, and pending hostname resolution.
- Full local Node suite passed: 17 passed, 0 failed. `node --check` for PoC `.mjs` files, fixture demo, and `git diff --check` passed.
- The model uses injected data only; no DNS lookup or network request was made. Tasks 1.3-1.8 remain BLOCKED and Tasks 1.9-1.10 remain NOT_STARTED. No paid API, external website, credential, database, system networking/security setting, commit, or remote push was used.

## 2026-12-07 - Independent development track mapping

- Updated ROADMAP.md to distinguish the Phase 1 browser security gate from existing browser-independent product tracks while preserving Phase 0-12 order and phase outcomes.
- Recorded Phase 2 foundation and internal design system as the next independent implementation candidate. At that point Phase 2 remained unapproved; no new phase tasks, application code, dependencies, or database changes were introduced in that update.

## 2026-12-07 - Approved Phase 2 foundation and design system slice

- Implemented the approved Laravel 13 / Livewire 4 foundation, Tailwind 4 CSS-first tokens, self-hosted licensed fonts/icons, reusable Blade components and local showcase, and responsive shell. Recorded the implementation choice in ADR-0003.
- Added local-only component and app-preview routes with explicit unavailable states. No FORMIQ schema migration, live scan, provider, payment, AI, or marketplace behavior was added or activated.
- `php artisan test` passed (41 tests / 108 assertions), Pint, PHP lint, Composer validation, Blade cache, `npm.cmd run build`, local route/asset checks, Phase 1 Node regression tests (17), and `git diff --check` passed.
- Captured and visually inspected responsive LTR light and RTL dark evidence at 375, 768, 1024, 1440, and 1920 pixels. No horizontal overflow was measured; component and keyboard interactions passed in Chrome.
- Fixed combined RTL responsive layout by constraining the showcase grid, made tooltip translation direction-aware, and corrected tab arrow handling and its Alpine selector. Reduced-motion and keyboard focus checks passed.
- Verified Tasks 2.1-2.5 for the approved first slice. Later Phase 2 scope remains approval-gated. No FORMIQ schema migration, MySQL/Hostinger production check, live scan, provider, payment, AI, or marketplace behavior was added or verified.

## 2026-12-08 - Local MySQL connection debug

- Reproduced the configuration cause without exposing secrets: the workspace .env has an empty DB_PASSWORD and no Laravel config cache is present.
- Found the configured Windows MySQL80 service stopped and no listener on TCP 3306. A normal and elevated service-start attempt both returned “Cannot open MySQL80 service”; the observed Laragon mysqld processes had no TCP listener.
- No .env credential, database, or migration was changed. Inspection of the installed Laravel FreshCommand flow confirms its repository check failed before the db:wipe branch, then the migration connection failed; this failed run did not drop tables.
- The issue remains BLOCKED until the intended local MySQL server is listening and its valid formiq account password is configured.

## 2026-12-08 - Local registration unblock

- Confirmed Fortify registration was enabled and both `/register` routes were present; registration failed at persistence because the configured local MySQL account was rejected and the database migrations were unapplied.
- Switched only the ignored workstation `.env` to a new SQLite database, applied the existing starter migrations, and added a Git ignore rule for local SQLite files. No schema migration or production database was changed.
- Verified all four migrations, the registration routes, the two registration feature tests (5 assertions), and `git diff --check`.
- Recorded the local SQLite and MySQL setup paths, local email-verification behavior, and rollback in the README and handover. MySQL and production database access remain unverified.

## 2026-12-08 - Restore MySQL development preference

- At the user's direction, restored the ignored workstation `.env` to MySQL (`127.0.0.1:3306`, database `formiq`, user `formiq`) and preserved the prior SQLite fallback file without selecting it.
- Confirmed Laragon MySQL 8.4 is already listening on port 3306 (`mysqld.exe`); the separate MySQL80 Windows service is stopped. `php artisan migrate:status` returns SQLSTATE 1045 for `formiq` while `DB_PASSWORD` is empty. Starting MySQL80 failed with `Cannot open MySQL80 service`; no second server should be started on the occupied port.
- Historical state at the time of this entry; the credential issue was later resolved. See the [MySQL 1045 recovery](docs/handover/2026-12-08-mysql-1045-resolution.md).
- No MySQL migration or data change was made. MySQL-backed registration remains BLOCKED until the active server accepts the `formiq` account and the intended database is confirmed.

## 2026-12-08 - Phase 2 public and workspace UI refinement

- Added the approved design-engineering homepage, clearer first-use dashboard, richer internal component reference, semantic surface tokens, responsive locale/theme treatments, and localized public/app navigation including the current Design Studio entry.
- Labeled sample visuals and planned capabilities clearly. No scan, audit, AI connection, export, live pricing, checkout, or new database behavior was added by this UI slice.
- Added feature assertions and responsive screenshot/measurement evidence. See `docs/phases/phase-2-ui-refinement.md` and `TESTING.md` for commands and results.
