# Phase 2 report: public and workspace UI refinement

**Date:** 2026-12-08  
**Task:** 2.8  
**Status:** VERIFIED  
**Approval:** User replied "yes" to the attached FORMIQ UI/UX redesign brief.  
**Decision:** [ADR-0006](../decisions/ADR-0006-phase-2-ui-refinement.md)

## Scope

Refine the public homepage, first-use dashboard, internal component reference, semantic UI tokens, local interactions, accessibility, and responsive behavior across English/French/Arabic and light/dark modes. Preserve the Phase 0-12 roadmap and existing module boundaries.

## Implementation

- Rebuilt the public homepage around design intelligence and design systems, with a product preview, capabilities, workflow, local component interaction, audience, pricing placeholder, and FAQ.
- Clearly identify illustrative visuals and planned capabilities. The page does not claim that scanning, AI, export, paid plans, or checkout are operational.
- Reworked both the local first-use preview and the actual authenticated workspace dashboard. The live dashboard emphasizes project setup, local Design Studio preview, recent project records, workspace access, and activity; its empty state explains that project URLs are stored without visiting or scanning them.
- Expanded the local component reference with section navigation, design-system examples, layout proportions, and copyable Blade samples.
- Added semantic sidebar/navigation and inverse-surface tokens, responsive layout rules, locale strings and accessible labels, plus local theme/language/mobile-menu behavior using the existing Alpine runtime.
- Added localizable text hooks to the shared empty-state component and expanded English/French/Arabic strings across the homepage, dashboard, and workspace empty state. Added feature assertions for the public page, locale selectors, internal component reference, and authenticated workspace dashboard.
- Corrected a cast mismatch in `Workspace::roleFor()` so it accepts an already-cast `WorkspaceRole` enum when rendering the authenticated dashboard. Raw stored role strings still pass through the enum parser.

## Impact and risks

- **Affected phase/task:** Phase 2 task 2.8; touches localization already tracked separately in task 2.6.
- **Files/modules:** public and workspace dashboard Blade views, the internal component reference and local preview, shared empty-state/sidebar/drawer/command-palette components, partials, Tailwind 4 CSS, browser-side copy/UI scripts, the workspace role accessor, feature tests, `DESIGN.md`, README/task/status/testing documentation, ADR, handover, and phase evidence.
- **Database:** no product migration or product-database write added. The authenticated screenshot check used existing migrations in a disposable SQLite file under the OS temporary directory and a synthetic verified user/workspace. The file was removed; `.env` and the configured MySQL database were not changed or contacted.
- **Breakage risk:** page-specific CSS or locale selectors could affect wrapping, navigation, focus, theme, and RTL behavior. Regression review covers all target viewports and language/direction combinations.
- **Security/performance:** no external integration, content execution, or runtime dependency is introduced. Reuses local assets and bundled Alpine; no new paid cost.
- **Rollback:** revert only the task 2.8 page/content/style/script/test/documentation changes and remove this ADR/report. Preserve the Phase 2 foundation and independent concurrent work. No data/service rollback is needed.

## Verification

- `php artisan test` — PASS, 61 tests and 261 assertions.
- `php vendor/bin/pint --test` — PASS.
- PHP syntax lint over `app`, `bootstrap`, `config`, `database`, `routes`, and `tests` — PASS, 82 files.
- `composer validate --strict --no-check-publish` — PASS.
- `php artisan view:cache` — PASS. Local preview and authenticated Design Studio routes are listed in the local route checks.
- `npm.cmd run build` — PASS; Vite 8.3.8 emitted app CSS 653.74 kB (72.36 kB gzip) and app JS 62.61 kB (17.92 kB gzip).
- `node --test --test-isolation=none tools/browser-poc/test/*.test.mjs` — PASS, 17 fixture-only tests.
- `node --check resources/js/formiq-ui.js` and `node --check resources/js/formiq-copy.js` — PASS. English/French/Arabic key coverage for the public page and both dashboard views — PASS.
- Chrome responsive review — PASS, 108 public/internal preview combinations plus 36 authenticated dashboard combinations, covering 375, 390, 768, 1024, 1440, and 1920 px, all three locales, and both themes. No horizontal overflow or `lang`/`dir`/theme mismatch was found.
- Mobile navigation opened and closed; Escape returned focus to the trigger. Locale and theme toggles passed. `git diff --check` — PASS.
- After captures are under `docs/evidence/phase-2-ui-refinement/after/`; browser measurements are recorded in `responsive-metrics.json` and `workspace-dashboard-metrics.json`.

## Boundaries and evidence caveat

Tasks 2.6 and 2.7 retain their separately recorded VERIFIED evidence in the Phase 3/4 follow-up. MySQL access, production configuration, and scanner/provider operations remain outside this UI task and retain their existing status. Before screenshots were not present for the public homepage or either dashboard when the redesign began; existing before evidence is available only for the component reference in `docs/evidence/phase-2/`. The browser checks cover responsive layout and listed interactions, not a complete assistive-technology audit.

## Post-verification motion polish

On 2026-12-08 the user requested livelier card and icon motion. The homepage now includes a gently floating hero preview, scroll-triggered sequential card reveals, and pointer hover feedback for cards and icons. CSS and the native `IntersectionObserver` API are used without a new dependency. The existing reduced-motion preference keeps reveal content visible and disables motion. This follow-up is **IN_PROGRESS** until a fresh responsive browser review is recorded; the original task evidence above predates these changes. See `docs/handover/2026-12-08-homepage-motion.md`.
