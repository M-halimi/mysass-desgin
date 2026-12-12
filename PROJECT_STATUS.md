# FORMIQ project status

**Updated:** 2026-12-12

- Current phase: Phase 6 - Component Lab, Studio, and exports
- Current task: Remaining Design System Studio review (IN_PROGRESS). DS-01 now has locally selected Button/Input/Card states; the saved design-system components also expose allow-listed variants with legacy defaults. Variant values persist in existing component configuration JSON, snapshots, duplicates, package output, and copy snippets. DS-03 saved breakpoint/mappings, bounded preview width, token references, and undo/redo are VERIFIED for automated scope. DS-04 licensed fonts and DS-07 bounded motion/responsive controls remain VERIFIED for automated scope. DS-08 reports button contrast from configured desktop/mobile mappings. DS-09 deterministic ZIP and CSS/Tailwind CSS v4/JSON component exports are VERIFIED for automated scope. Phase 5.2 includes saved Phase 8 comparison summaries. Studio browser, keyboard, accessibility, responsive, and performance review remains open.
- Local MySQL schema: Laragon MySQL 8.4.3 was restarted after its stopped process caused a local 2002 refusal; read-only checks on 2026-12-12 confirm it responds on 127.0.0.1:3306. There are 43 tables and 32 migrations `Ran`; migration 000028 added nullable component motion JSON without backfill. DS-09 snippet exports and Phase 5 report v2 add no schema. Latest read-only counts show 5 design systems, 15 components, 396 design-system tokens, 16 version rows, and 2 retained reports. Phase 5's MySQL transaction smoke rolled back; zero compliance comparisons remain. A full Studio CRUD/import/export request flow against MySQL remains unverified.
- Latest completed increment: Phase 6 component state previews and registered variants (VERIFIED for automated local behavior; no migration or MySQL write; see ADR-0032 and the latest handover)
- Other verified tasks: Phase 2 tasks 2.1-2.8, Phase 3 tasks 3.1-3.4, Phase 4 tasks 4.1-4.2, Phase 5 tasks 5.1-5.2, Phase 6 tasks 6.1-6.5 (foundational scope), Phase 8 tasks 8.1-8.2, and Phase 10 tasks 10.1-10.2. Additional Phase 6 Studio milestones remain in progress.
- Git baseline: commit `50a8a58` (`50a8a5890ef06e03686253cb662e4cf5503062ba`), tag `phase-0-baseline`, branch `phase/1-browser-provider-poc`. Existing Phase 1 security work remains uncommitted and preserved.

## Phase 12 - Verification and deployment preparation

- Tasks 12.1-12.2: IN_PROGRESS. `composer ci:check` passes with full-project PHPStan at 0 errors and Pest at 165 tests / 1364 assertions; 28 Node tests, 191-file PHP syntax, 101-route listing, route/event/view cache rehearsal, and Vite production build pass. The CI workflow now targets PHP 8.4 and the example environment uses the database queue. The exact Hostinger plan and production runtime remain unverified.
- Browser responsive/RTL, keyboard, screen-reader, and page-performance review; dependency advisory scan; host cron, mail, private storage, backup/restore, and production health checks remain open. No migration, MySQL write, production access, or deployment was performed. See `docs/phases/phase-12-verification-deployment-preparation.md`, `docs/runbooks/hostinger-deployment.md`, and ADR-0033.

## Phase 1

Tasks 1.1 and 1.2 are VERIFIED as baseline/research work. Tasks 1.3-1.8 remain BLOCKED: there are no provider credentials or independently verified egress boundary. The browser harness and SSRF model are fixture-only and make no network requests. Tasks 1.9-1.10 remain NOT_STARTED. No provider has been selected, no paid service activated, and no live scan or SSRF protection is operational.

## Expanded implementation authorization

On 2026-12-08 the user authorized continued implementation of independent FORMIQ modules mapped to the existing roadmap, recorded in ADR-0004 and TASKS.md. Phase 2 foundation/localization, Phase 3 identity/workspaces, Phase 4 project registration without scans, Phase 5 data-backed reports, Phase 6 Component Lab/Studio/deterministic exports, Phase 7 curated marketplace/admin, Phase 8 local compliance, Phase 10 billing foundation, and Phase 12 verification/deployment preparation are in scope. Live scanning, AI-provider calls, live monitoring, paid services, live payment processing, production database changes, and production deployment remain gated.

## Phase 2 first-slice implementation

The user approved the first foundation/design-system slice on 2026-12-07. Implemented: Laravel 13 with the official Livewire starter base; Tailwind 4 CSS-first tokens; self-hosted Noto fonts and Lucide SVGs; reusable Blade components; a local component showcase; and a responsive navigation shell with explicit unavailable states. Basic starter-kit registration and login routes are enabled. The resolved versions are recorded in `composer.lock` and `package-lock.json`; the local versions are listed in `docs/phases/phase-2-foundation.md`.

- Task 2.1: VERIFIED. Composer/npm locks are present, no React/Vue/Inertia runtime was introduced, and the Vite production build succeeds.
- Task 2.2: VERIFIED. Light/dark tokens, typography, spacing, motion, focus, and RTL primitives passed rendered browser checks. Combined dark-theme RTL layouts were verified at five viewport widths after fixing content width and tooltip positioning.
- Task 2.3: VERIFIED. The local showcase renders and component interaction checks passed for dropdown, dialog, drawer, tabs, Ctrl+K command palette, theme, language, and mobile drawer.
- Task 2.4: VERIFIED. LTR light and dark-theme RTL screenshots at 375, 768, 1024, 1440, and 1920 pixels were captured and inspected; measured document widths showed no horizontal overflow.
- Task 2.5: VERIFIED. Pest, Pint, PHP lint, Composer validation, Blade compilation, Vite production build, local route/asset checks, Phase 1 Node regression tests, and `git diff --check` passed. Keyboard, focus, tooltip, and reduced-motion browser checks passed. See `TESTING.md` and the Phase 2 report.

During verification, an RTL content-width constraint and an LTR-only tooltip transform were corrected. Tabs now reverse left/right arrow behavior in RTL, and their Alpine selector no longer contains malformed quote escaping. The ten final responsive captures are stored in `docs/evidence/phase-2/`.

## Phase 2 follow-up

- Tasks 2.6-2.8: VERIFIED. Locale behavior, authenticated locale/theme preferences, and the public/workspace UI refinement are implemented. Localization, responsive, interaction, build, and full-suite evidence are recorded in `TESTING.md` and `docs/phases/phase-2-ui-refinement.md`.
- Homepage motion polish requested on 2026-12-08: IN_PROGRESS. The hero preview now floats subtly, feature cards reveal in sequence as they enter view, and card/icon hover states respond to pointer input. Reduced-motion behavior is included; this follow-up has not had a new browser review yet. See `docs/handover/2026-12-08-homepage-motion.md`.

## Phase 3 - Identity and workspaces

- Tasks 3.1-3.4: VERIFIED locally. Registration creates a personal owner workspace; workspace switching, memberships and role checks, hashed expiring invitations, ownership transfer, account deletion safeguards, and limited activity records are implemented. Workspace/project policy and cross-workspace isolation tests are included in the Pest suite.
- Local email-verification convenience: IN_PROGRESS. A local-only signed verification link has been added to the verification notice for the current account; production email verification is unchanged. Awaiting a manual browser-flow review. See `docs/handover/2026-12-08-local-verification-flow.md`.
- Database impact: six additive workspace migrations were applied to the confirmed empty local MySQL `formiq` schema. No production database was touched.

## Phase 4 - Project registration only

- Tasks 4.1-4.2: VERIFIED locally. Workspace-scoped projects support create/edit/archive/restore/delete, and project pages store normalized HTTP(S) URLs. Policy and tenant isolation tests pass. URL checks reject obvious local/private targets but do not resolve DNS or make network requests; this is not an SSRF control.
- No audit records, browser jobs, scans, or external website requests were added.

## Phase 5 - Reports

- Tasks 5.1-5.2: VERIFIED for immutable, workspace-scoped reports of saved design-system data and authorized JSON/HTML downloads. New schema-v2 reports also include bounded summaries of prior persisted Phase 8 local comparisons; v1 reports remain readable. Reports state that no website was scanned and provide no accessibility certification.
- Migration 000013 created `design_system_reports` additively and remains applied on local MySQL only. The current read-only check shows two retained report rows. A transaction-scoped MySQL smoke generated a local comparison and schema-v2 report, then rolled back; compliance comparison row count remained zero.
- Report tests pass (10 / 125 assertions); report/compliance tests pass (20 / 211); report-scoped PHPStan passes (0 errors). Full Pest passes 163 / 1318; Pint, PHP syntax (392 files), Vite build, four report routes, and Blade cache checks pass.
- At the initial Phase 5 checkpoint, the full suite had two Settings page response failures and full-project PHPStan had 20 findings outside the report scope. Later full-suite runs no longer reproduce the Settings failures; full-project PHPStan now passes with 0 errors after the Phase 12 type fixes. Report browser review remains pending. See `docs/phases/phase-5-reports.md`, ADR-0031, and the latest Phase 5 handover.

## MySQL, hosting, and security boundaries

- The local Laragon MySQL 8.4 connection issue is FIXED. The intended MySQL 8.4.3 instance responds at `127.0.0.1:3306`; latest read-only checks connect to `formiq` and report 43 tables and 32 applied migrations. Current observed counts include 396 design-system tokens, 15 component rows, 5 systems, 16 version rows, and 2 saved reports. These retained rows were not written by the current Pest suite, which uses in-memory SQLite. All observed user/workspace rows are preserved. The ignored workstation `.env` contains a local-only password; it is not recorded in Git or project documentation. See the MySQL and phase handovers.
- MySQL-backed registration/workspace/project/preferences smoke verification passed with rollback-isolated test data. Registration and login round-trip checks also passed earlier. Email verification remains enabled; with `MAIL_MAILER=log`, local verification links are written to `storage/logs/laravel.log` instead of being emailed.
- This is the developer's local database only. Production credentials, schema, and deployment have not been changed or verified. Never use `migrate:fresh` against a database that may contain user data.
- Hostinger account/plan capabilities, production PHP, MySQL compatibility, deployment, cron, and queue behavior are unverified.
- Internal app preview and component routes are registered only in `local` and `testing` environments. The public Uiverse catalog at `/buttons` is a separate static route.
- Live scanning, provider integration, live payment processing, AI-provider calls, and visual monitoring remain unimplemented or gated. Marketplace entitlement-backed private downloads and offline manual payment review are implemented. The Studio's deterministic saved-data ZIP export is implemented and test-verified on SQLite. No production deployment or paid service is active.
- Rollback: code changes can be reverted by module. Reverting Phase 3/4/6 migrations against a database with dependent user data requires a backup and explicit data review; do not drop populated tables automatically.

## Phase 6 public catalog slice

- Task 6.5: VERIFIED in the local application. The 1,231-button catalog has search, popular-tag filtering, pagination, isolated previews, copyable source, and creator/license links. Pest and browser review passed; see `TESTING.md` and `docs/phases/phase-6-uiverse-buttons.md`.
- No database migration or runtime Uiverse request is used. The catalog is static and read-only. The route is in application code and has not been deployed to hosting.
- Source commit: `adbd2adde0a299a3956ea288fb444ec01891ca41`. See `docs/decisions/ADR-0005-uiverse-button-catalog.md` and `docs/handover/2026-12-08-uiverse-buttons-request.md`.
- Tasks 6.1-6.4 now have verified foundational implementation evidence in `docs/phases/phase-6-design-studio.md`: first-party labs; workspace-scoped persistence/lifecycle; immutable publishing and validated imports; and deterministic authorized exports from saved data.

## Phase 6 Design System Studio foundation

- 2026-12-12 component variant follow-up: Button/Input/Card variants now save through the existing validated configuration JSON, appear in immutable snapshots and duplicates, drive local previews, and carry into deterministic package/snippet output. Legacy component JSON without a variant resolves to its registry default. The Interact inspector also supports independent local states for each preview component. No migration or MySQL write was made. Automated tests cover the behavior; Studio browser, keyboard, and accessibility review was not run, so DS-01 remains IN_PROGRESS. See ADR-0032 and the latest handover.

- Tasks 6.1-6.4: VERIFIED for the recorded first-party authoring, persistence, versioning, import, and token/CSS package scope. The current local MySQL schema has 32 applied migrations, including 000025/000026 token layers, 000027 mobile component mappings, and 000028 component motion JSON. SQLite feature tests cover saved breakpoint, undo/redo, duplication, snapshots, and exports; a full Studio request flow remains unverified.
- DS-00, DS-02, DS-05, DS-06, DS-07, DS-08, and DS-09 are VERIFIED for their recorded automated scopes. DS-03 undo/redo, primitive-to-semantic references, registered mobile mappings, the saved bounded breakpoint, and bounded custom-width preview controls are VERIFIED; arbitrary CSS and user-defined breakpoints remain rejected. DS-01 and DS-10 browser/keyboard/accessibility/performance reviews remain open. DS-05 uses one registry for component defaults, field validation, component variants/states, save validation, and package definitions. ZIP packages include pinned Button Library metadata with attribution and exclude community snippets. DS-09 provides a validated saved-data ZIP and copyable Button/Input/Card CSS, Tailwind CSS v4, and JSON, including variant/mapping/motion metadata. DS-08 provides local recommendations and component-mapped contrast feedback. DS-04 provides validated color/typography controls and a licensed local font catalog.
- Latest verification: full Pest passed 165 tests / 1364 assertions; JavaScript passed 28 tests; focused Studio authoring/package tests passed 38 / 427; full-project PHPStan passed with 0 errors; Pint, Vite build, and Phase 6 PHP/Blade checks passed. See `TESTING.md`.
- See `docs/phases/phase-6-design-studio.md`, ADR-0007, ADR-0013/0014/0023/0024/0025/0026/0027/0028/0029/0030, and the latest Studio component-snippet handover.

## Phase 7 - Curated marketplace and admin

- Tasks 7.1-7.3: VERIFIED for the approved local scope: authenticated curated catalog and original demos; versioned license/package fulfillment and protected downloads; marketplace CRUD/publishing; central metrics/activity/directories; protected membership and platform controls; safe runtime/failed-job views; and selected-success security-event history. Browser review remains pending. The security log does not capture denied attempts or provide tamper-proof forensic storage.
- Local MySQL migrations 000016-000024 are additive. All 32 migrations report `Ran` and the local schema has 43 tables. Migration 000022 added one Free plan and three active no-charge subscriptions; migration 000023 added four fulfillment tables; migration 000024 added the empty security-event table. Orders, payment records, direct entitlements, credit ledgers, licenses, packages, acceptances, downloads, and security events remain empty after rollback smokes. Production remains untouched.
- Marketplace tests cover admin allowlist enforcement, category/product CRUD, version publishing, explicit license persistence, private package upload, free and premium orders, manual verification, workspace authorization, download response headers, entitlement enforcement, version/license snapshot checks, request history, RTL, CSS validation, repeat seeding, and security-event integration. At the Phase 7 verification checkpoint, the full suite passed 142 tests / 1125 assertions; the latest full-suite result is 165 tests / 1364 assertions. Browser layout/keyboard review remains pending. See `docs/phases/phase-7-marketplace.md`, ADR-0015/0016/0021/0022, and the current handover.

- Admin Control Center tests pass (8 tests / 73 assertions); platform settings pass (7 / 40); billing passes 10 tests / 97 assertions. Billing covers free assignment, manual payment transitions, renewal snapshots, workspace authorization, product entitlements, credits/idempotency, localized views, and reference privacy. Focused application PHPStan passes with 0 errors. See ADR-0019/0020 and the billing handover.
- A verified local admin account (`admin@formiq.local`) was provisioned in the local MySQL database and added to the ignored local `.env` allowlist. Its generated password was delivered in chat and is not stored in the repository. Production was not changed; see the latest local-admin handover.

## Phase 10 - Provider-independent billing foundation

- Tasks 10.1/10.2: VERIFIED. Configurable plans and snapshots, workspace orders/subscriptions, offline payment records with admin verification, direct/subscription entitlements, and an idempotent credit ledger are implemented. Owners/administrators can create workspace orders; only verified allowlisted platform admins can manage plans, verify/reject payments, and adjust credits. Default Free plans are assigned to new workspaces and were backfilled to existing workspaces without orders or charges.
- Migration 000022 adds eight billing tables and seeds one zero-price Free plan. Local MySQL now has 43 tables and 28 applied migrations, 3 active Free subscriptions, and no payment/order/entitlement/credit rows after rollback smokes. A MySQL transaction exercised plan and marketplace fulfillment and was rolled back. Production was not contacted.
- Marketplace purchase fulfillment consumes the billing foundation; online gateways, live charges, automatic renewal, receipt upload, and tax/invoice logic remain unimplemented. See ADR-0020/0021 and the Phase 10/7 reports.

## Phase 8 - Local compliance

- Tasks 8.1/8.2: VERIFIED for deterministic comparison of saved baseline colors, typography, spacing, radii, and component configurations against pasted Studio token exports or user-supplied local fixtures. Versioned rule profiles store tolerances, root-font normalization, and issue severity; results include hashes and immutable JSON snapshots/downloads.
- Comparison inputs/results are scoped to the current workspace. Local MySQL migrations 000019/000020 create two additive tables with composite workspace/system/profile foreign keys. All result writes in the MySQL smoke were rolled back; the tables remain empty. Feature tests verify imports/fixtures, tolerances, severity, profile versions, immutability, authorization, JSON download, RTL and theme attributes.
- No URL is fetched, no browser capture or scan is performed, and no accessibility certification is issued. Responsive browser review remains pending. See `docs/phases/phase-8-compliance.md`, ADR-0017, and the current handover.

- Current verification run: full Pest 129 tests / 950 assertions; compliance-focused suite 10 / 86; Admin Control Center suite 8 / 73; Admin platform-settings suite 7 / 40. Compliance-scoped and Admin Control Center application PHPStan pass. The suite uses SQLite `:memory:`; the local MySQL migration retained 6 defaults and no test activity rows.

## Phase 2 UI refinement

- Task 2.8: VERIFIED. On 2026-12-08 the user approved and completed the public homepage, first-use dashboard, component-reference, semantic-token, and responsive accessibility refinement in the supplied brief. Implementation uses the existing Laravel/Blade/Livewire/Alpine/Tailwind stack.
- The UI includes the actual workspace dashboard and its data-backed empty state, with explicit copy that project URLs are stored only and are not visited or scanned. No product database migration, paid dependency, scanner/API, AI connection, checkout, or product-data behavior was added.
- Pest passed with 61 tests and 261 assertions; Pint, PHP lint (82 files), Composer validation, Blade compilation, Vite production build, the Node regression suite (17 tests), route checks, locale-key audit, and `git diff --check` passed. Chrome measured 108 public/internal preview combinations and 36 authenticated workspace-dashboard combinations across target viewports, locales, and themes, with no overflow or language/theme mismatch. See `TESTING.md`, `docs/phases/phase-2-ui-refinement.md`, and the captured evidence under `docs/evidence/phase-2-ui-refinement/`.
- A disposable temporary SQLite database and synthetic verified account were used only for the authenticated screenshot pass, then removed. The configured MySQL database was not contacted. Tasks 2.6 and 2.7 are VERIFIED by the Phase 3/4 follow-up. Public and dashboard before-captures were absent at task start, so existing before evidence is available only for the component reference.
