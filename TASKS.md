# FORMIQ task tracker

Statuses: NOT_STARTED, IN_PROGRESS, BLOCKED, FAILED, VERIFIED, APPROVED. A task is VERIFIED only when its stated evidence exists.

## Phase 1 - Browser provider feasibility

- [x] 1.1 Review architecture and establish Git baseline — VERIFIED
- [x] 1.2 Compare browser-provider candidates — VERIFIED
- [ ] 1.3 Implement isolated provider-independent browser PoC — BLOCKED
- [ ] 1.4 Verify real desktop and mobile screenshot capture — BLOCKED
- [ ] 1.5 Verify DOM and computed CSS extraction — BLOCKED
- [ ] 1.6 Verify SSRF protections for navigation, redirects, DNS rebinding, and subresources — BLOCKED
- [ ] 1.7 Measure fidelity, execution time, timeout behavior, resource limits, and scan costs — BLOCKED
- [ ] 1.8 Evaluate privacy, DPA, retention, and deployment compatibility — BLOCKED
- [ ] 1.9 Document recommended provider and alternatives in an ADR — NOT_STARTED
- [ ] 1.10 Final verification and Phase 1 report — NOT_STARTED

No paid service may be activated without explicit user approval. Missing credentials or infrastructure must be recorded as BLOCKED, not represented as a successful test.

Task 1.3 has a fixture-only contract harness and a deterministic SSRF policy fixture model under `tools/browser-poc/`; neither launches a browser, resolves DNS, nor makes network requests, and neither counts as a completed capture PoC or effective SSRF control. Phase 1 security architecture, threat model, provider decision framework, and readiness report are documented separately. Tasks 1.3-1.8 remain blocked until required provider access and an independently verified egress-control path are available. Tasks 1.9-1.10 remain not started.

The roadmap identifies independent product tracks alongside the Phase 1 browser gate. The first Phase 2 foundation slice was explicitly approved on 2026-12-07. The Phase 1 browser tasks and their statuses are unchanged.

## Phase 2 - Laravel foundation and internal design system (first slice APPROVED; completed)

- [x] 2.1 Create Laravel 13 foundation with the official Livewire starter kit, pinned dependencies, and local build tooling - VERIFIED
- [x] 2.2 Establish CSS-first primitive and semantic design tokens for light/dark, typography, spacing, layout, motion, focus, and RTL - VERIFIED (five dark-theme RTL viewport widths and interaction states checked)
- [x] 2.3 Build reusable accessible Blade components and an internal component showcase - VERIFIED
- [x] 2.4 Build responsive application navigation shell with honest unavailable module states - VERIFIED (LTR and RTL screenshots at five widths; no horizontal overflow)
- [x] 2.5 Run requested checks, update phase evidence, and write handover - VERIFIED (PHP/Pest/Pint/Composer/Blade/Vite/Node/routes/browser checks recorded)

The first approval completed the Phase 2 foundation slice. At that point no FORMIQ product-domain migration had been added and the starter migrations were applied only to local SQLite. The later expanded authorization below approved additional independent work. See the Phase 2 report and the dated handovers for the sequence of changes.

## Expanded user authorization - 2026-12-08 (ADR-0004)

The user authorized continued implementation of the independent modules below without repeated approval, preserving roadmap numbering, MySQL as the product target, and the Phase 1 scanner-security gate. Use statuses NOT_STARTED, IN_PROGRESS, BLOCKED, and VERIFIED; do not mark work VERIFIED without evidence.

### Phase 2 - Remaining foundation

- [x] 2.6 Complete English/French/Arabic locale switching and public-site language direction behavior - VERIFIED (local rendering and Node localization regression suite)
- [x] 2.7 Persist user locale/theme preferences and connect the application shell to actual workspace data - VERIFIED (MySQL smoke test and preference persistence checks)
- [x] 2.8 Refine the public homepage, first-use dashboard, component reference, semantic UI tokens, and responsive accessibility across English/French/Arabic and light/dark themes - VERIFIED (61 Pest tests, Pint, build, and 144 responsive checks; see the Phase 2 UI report)

Task 2.8 was separately approved on 2026-12-08. It is presentation, copy, local interaction, and verification work with no database migration or product-service activation. Tasks 2.6 and 2.7 have separate VERIFIED evidence.

The user requested an additional homepage motion polish on 2026-12-08. Its CSS/JavaScript implementation is in progress pending a fresh browser review; the earlier VERIFIED evidence remains for the original task scope.

### Phase 3 - Identity and workspaces

- [x] 3.1 Complete identity/profile/password/session/preferences lifecycle and admin authorization - VERIFIED (registration, login, profile lifecycle, and deletion safeguard coverage)
- [x] 3.2 Create personal/team workspaces and active-workspace switching - VERIFIED (MySQL smoke and workspace feature coverage)
- [x] 3.3 Add membership roles, invitation lifecycle, policies, and cross-workspace isolation checks - VERIFIED (policy, invitation, and tenant-isolation feature coverage)
- [x] 3.4 Add workspace activity records for authorized changes - VERIFIED (activity assertions and immutable application behavior)

Follow-up: a local-only direct verification link now supports the registration flow when no local mail transport delivers messages. This small change is IN_PROGRESS pending manual browser review; production email verification remains required.

### Phase 4 - Project registration only

- [x] 4.1 Create/edit/archive/delete projects and register website/page URLs without scanning - VERIFIED (local MySQL persistence smoke and feature coverage)
- [x] 4.2 Verify project policies, URL validation, and tenant isolation - VERIFIED (cross-workspace policy and URL normalization/rejection tests)
- Audit creation, browser jobs, providers, and live scans remain BLOCKED by Phase 1.

### Phase 5 - Reports

- [x] 5.1 Generate deterministic reports from actual stored design-system data - VERIFIED (immutable schema-versioned snapshots; no scan/compliance/a11y claims; see Phase 5 report)
- [x] 5.2 Add authorized JSON/HTML exports and report history - VERIFIED (workspace Policies, private/no-store downloads; new report schema v2 includes prior saved Phase 8 comparison summaries, preserving v1 compatibility; report tests 10 / 125 assertions)
- Phase 5 reports include only same-system/workspace saved comparisons, capped at 10 results and 50 sanitized findings each; raw expected/actual input values remain excluded. No website scan or live assessment runs during report generation. See ADR-0031 and the latest Phase 5 handover.

### Phase 6 - Component Lab, Studio, and exports

- [x] 6.1 Implement first-party color, typography, button, input, card, shadow, radius, spacing, gradient, contrast, and theme labs - VERIFIED for automated scope (SQLite tests cover HEX/RGB/HSL/OKLCH, alpha, generated shades, modular/stepped/fluid scale, responsive mobile sizes, font weights, contrast, component variants, per-component interaction states, and persistence; Studio browser review remains pending)
- [x] 6.2 Persist design systems, drafts, components, tokens, themes, duplicate/delete, and version history - VERIFIED (SQLite lifecycle/isolation tests; all 32 local MySQL migrations report Ran; rollback-only MySQL smoke covered create/save/relink/duplicate/mobile component mapping/package CSS alias; full Studio request flow remains unverified)
- [x] 6.3 Publish immutable versions and validate/import JSON tokens - VERIFIED (SQLite immutable-snapshot, validation, conflict, and import tests)
- [x] 6.4 Generate validated deterministic AI-ready ZIP exports from saved data - VERIFIED (SQLite tests cover repeatable saved-data package format v2, authorization, escaped owner text, JSON/CSS/Tailwind 4, Button/Input/Card examples, offline HTML preview, docs, `AGENTS.md`, AI instructions, and SHA-256 manifest)
- [x] 6.5 Publish a public, searchable, paginated snapshot of all official Uiverse buttons with isolated previews, copyable source, and attribution - VERIFIED in the local application (user-authorized 2026-12-08; see ADR-0005 and the Phase 6 report)
- The catalog is static and read-only. Request-time scraping, automatic sync, other Uiverse categories, database-backed user content, and production deployment remain outside this task.
- DS-05 Shared component registry - VERIFIED (one allow-listed registry drives Button/Input/Card defaults, variants, editor field categories and preview states, save validation, and package definitions; Studio links to the pinned Button Library and package exports all 1,231 metadata entries with attribution and MIT notice; snippets and database migrations are excluded)
- DS-08 Local actionable recommendations - VERIFIED for deterministic body/button text contrast rules with temporary preview, policy-checked validated apply, and user/system/theme-scoped session dismissal. The Component Lab also reports button text contrast from selected desktop/mobile token mappings. This is not a complete accessibility audit; no AI provider or migration is used.
- DS-06 Section builder - VERIFIED for allow-listed editable/reorderable sections, bounded plain-text content, preview visibility/styles, workspace authorization, optimistic locking, legacy preset normalization, and deterministic JSON/CSS/escaped-HTML exports; no migration required.
- DS-03 Undo/redo, primitive/semantic references, mobile component token mappings, and bounded custom-width preview controls - VERIFIED for up to 20 saved edits, same-theme primitive sources, semantic aliases, registered Button/Input/Card mobile mappings, independent local interaction states, and a 320-1440px local preview range. The saved mobile breakpoint is bounded to 480-1024px with a 768px default and drives mobile mappings/type behavior and package CSS. Alias values materialize from their source; component mappings accept semantic tokens only. Arbitrary CSS and user-defined breakpoints remain rejected. Additive migrations 000025-000027 are applied to local MySQL; the breakpoint and variants use existing JSON.
- DS-04 color controls - IMPLEMENTED and tested for HEX/RGB/HSL/OKLCH with alpha, opacity editing, and 11 generated shades; saved values remain validated `#RRGGBB` or `#RRGGBBAA`. The licensed Noto/system font catalog, legacy-stack CSS normalization, and localized OFL notices are IMPLEMENTED and tested; exports reference font names without bundling binaries. Studio browser review remains pending; see ADR-0027 and the 2026-12-11 handover.
- DS-04 modular type scale - IMPLEMENTED and tested; ratio presets recalculate the existing heading-size token, and the live H1-H3/body/caption preview derives from persisted body/heading sizes without a migration or separate unsaved ratio.
- DS-04 responsive typography - IMPLEMENTED and tested; mobile body/heading sizes, whitelisted body/heading weights, and stepped/fluid scale mode are editable saved tokens. Fluid mode interpolates bounded sizes from 320px to 768px in the preview and package CSS. Migrations 000014/000015 backfill existing themes without overwriting values and were applied to local MySQL only.
- DS-07 motion and responsive controls - VERIFIED for automated local behavior: per-component `none`/`lift`/`press` effects, allow-listed duration tokens, reduced-motion handling, and a saved 480-1024px mobile breakpoint with 768px legacy default. Snapshots, undo/redo, duplication, preview, and deterministic CSS/docs exports preserve the setting. Arbitrary responsive CSS remains rejected. Motion migration 000028 is local-only and adds nullable JSON without backfill; the breakpoint uses existing settings JSON.
- DS-09 export engine - VERIFIED for automated scope: saved-data package format v2 includes the approved documentation, tokens/themes, Blade examples, HTML examples, sections, component registry, and SHA-256 manifest; copyable Button/Input/Card CSS, Tailwind CSS v4, and schema-versioned JSON include validated variants, mappings, breakpoint, focus, and motion. Studio browser review remains tracked by DS-01/DS-10. See ADR-0030/0032 and the latest handover.
  - DS-01 Navigation and Studio workspace - IN_PROGRESS (the routed editor now follows the supplied reference with an activity rail, section/component navigator, token-driven sample page, Design/Layout/Interact/read-only Code inspector tabs, and preview mode. It remains bound to saved design-system data; browser, keyboard, accessibility, and responsive review remain pending).
- Studio milestone detail, remaining brief scope, browser-review limits, and exact verification commands are in `docs/phases/phase-6-design-studio.md`; ADR-0013/0014/0028/0029/0030 and the latest handover document DS-05/DS-08/DS-09.

### Phase 7 - Curated marketplace and admin

- [x] 7.1 Add curated categories/catalog/detail pages and three clearly labelled original demo design systems (AXIS, PURE, NASS) - VERIFIED for catalog, versioned snapshots, real token/component/documentation specimens, theme/RTL previews, route authorization, and seeded data; browser visual review pending
- [x] 7.2 Implement search, filters, sorting, preview, favorites, license, entitlement, and download history - VERIFIED (admin-published immutable license snapshots, private versioned ZIP packages, explicit customer acceptance, Free no-charge fulfillment, Phase 10 manual paid orders/entitlements, workspace-authorized streaming downloads, and customer/admin request history; 12 focused tests / 149 assertions plus MySQL rollback smoke)
- [x] 7.3 Add admin CRUD/publishing with policy checks and activity logs - VERIFIED (verified allowlist; marketplace category/product CRUD and publishing; actual metrics/activity; user/workspace directories; protected single/bulk membership actions; mutable local catalog/compliance flags; safe runtime/credential-presence view; read-only failed-job metadata; dedicated append-only application log for selected successful membership, feature, marketplace/package, and billing actions. Scanner/AI/payment/monitoring flags remain locked off. Denied attempts and tamper-proof forensic logging are outside this task; browser review remains pending.)
- Live payment processing and vendor publishing remain out of scope; offline order records and manual administrator verification are implemented under Phase 10.

### Phase 8 - Local compliance

- [x] 8.1 Compare saved/imported tokens and local fixtures for color, typography, spacing, radius, and component rules - VERIFIED for deterministic local comparison, schema validation, workspace isolation, and no-scan labels; browser review pending
- [x] 8.2 Persist versioned tolerances, issue severity, immutable results, and JSON output - VERIFIED for additive profile/result tables, tolerance normalization, severity mapping, immutable snapshots, authorized JSON downloads, and rollback-isolated MySQL smoke; browser review pending
- Live website audit evidence remains unavailable until Phase 1 is complete.

### Phase 10 - Billing foundation

- [x] 10.1 Add configurable plans, entitlements, manual payment records, purchase/subscription history - VERIFIED (default Free plan, workspace-scoped orders, immutable snapshots, manual offline payment submission/review, localization, admin plan tools, SQLite Pest, and local MySQL schema smoke)
- [x] 10.2 Add transactional idempotent credits/entitlement grants and authorization checks - VERIFIED (row-locked credit ledger, bounded non-negative adjustments, plan/product entitlements, workspace/admin gates, snapshot-preserving renewals, and rollback-isolated MySQL fulfillment smoke)
- No payment gateway, live charge, or paid API is authorized.

### Phase 12 - Verification and deployment preparation

- [ ] 12.1 Run security, regression, responsive/RTL, performance, and production-build checks for completed modules - IN_PROGRESS (Composer CI, Pest, PHPStan, Pint, Node, PHP lint, route/cache rehearsals, and Vite build pass; browser review, page-performance audit, and advisory-feed scan remain unverified)
- [ ] 12.2 Prepare Hostinger deployment artifacts/runbooks without deploying or modifying production - IN_PROGRESS (conditional draft runbook prepared; exact plan, cron, backup/restore, private storage, and production checks remain unverified)

MySQL remains the target database. The local Laragon MySQL 8.4 connection was repaired after the original SQLSTATE 1045 credential mismatch. Latest read-only checks confirm 43 tables and all 32 migrations `Ran`; migrations 000025/000026 add token-layer metadata and clone existing semantic values into primitive source rows, 000027 adds nullable mobile component mappings, and 000028 adds nullable component motion configuration without backfill. The saved mobile breakpoint and DS-09 snippet exports use existing data and add no schema. Latest observed local counts are 3 users, 3 workspaces, 3 memberships, 29 workspace activities, 5 design systems, 15 component rows, 396 design-system token rows, 16 version rows, and 2 saved reports. Other current observations include 3 marketplace products, 3 product versions, 6 feature flags, and no billing orders, manual payment records, workspace entitlements/credits, marketplace downloads/license acceptances/packages, or compliance comparison results. Pest uses SQLite `:memory:` and did not write these retained MySQL rows. Production DB configuration remains unverified; never use `migrate:fresh` against data that may be retained. See the MySQL and phase handovers.
