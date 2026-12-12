# Phase 6 task 6.5: public Uiverse Buttons catalog

**Status:** VERIFIED in the local application  
**Date:** 2026-12-08  
**Scope approval:** User selected the complete catalog and asked for it to appear on the FORMIQ website. Recorded in [ADR-0005](../decisions/ADR-0005-uiverse-button-catalog.md).

## Delivered

FORMIQ now has public routes at `/buttons` and `/buttons/{id}/preview`. The page contains 1,231 community button examples from the official [uiverse-io/galaxy](https://github.com/uiverse-io/galaxy/tree/adbd2adde0a299a3956ea288fb444ec01891ca41/Buttons) Buttons directory, pinned to commit `adbd2adde0a299a3956ea288fb444ec01891ca41`. Visitors can search titles, creators, and tags; filter popular tags; page through 24 results; preview each button; and inspect/copy its source. Creator, Uiverse post, repository, and MIT license links are shown.

The marketing navigation and footer link to the catalog. English, French, and Arabic labels are provided, with Arabic RTL layout. The preview CSS is built separately and scans the committed snippets so their styles do not affect the FORMIQ catalog page.

## Impact and boundaries

- **Affected phase/task:** Phase 6, task 6.5 only. Remaining Phase 6 design-system authoring and exports are not part of this slice.
- **Modules/files:** `PublicButtonCatalogController`, public routes, catalog and preview Blade views, preview CSS/Vite entry, localized labels and marketing links, static catalog data, offline importer, license notices, security/architecture documentation, tests, and task-specific ADR/report/handover.
- **Necessity:** Provide the requested searchable, copyable button collection directly on the FORMIQ site.
- **Database:** None. The catalog is a shared static snapshot and has no workspace or user state.
- **Breakage risk:** The separate preview stylesheet avoids global style collisions. Catalog requests read at most 24 source files per page. The checked-in snapshot adds approximately 3.44 MB.
- **Security:** Imported code is treated as untrusted, escaped in the catalog, screened by a fail-closed importer, and served raw only in a script-disabled sandboxed frame with restrictive CSP. Preview links have no destinations; external network sources are blocked.
- **Dependencies/cost:** No package, paid service, or runtime Uiverse dependency was added. Upstream changes require a reviewed manual import.
- **Effort:** Medium-to-high, as estimated in ADR-0005.

## Verification evidence

Exact commands, results, responsive measurements, and browser captures are listed in [TESTING.md](../../TESTING.md). The catalog-specific Pest suite passed (4 tests, 22 assertions), Pint passed for the catalog controller, routes, and test, and PHP lint, Composer validation, Blade caching, route registration, Node syntax checks, the Vite production build, and `git diff --check` passed. The full workspace test suite currently has one failure in an unrelated dashboard workspace-role path, and repository-wide Pint reports formatting findings in other Phase 3 files. Chrome responsive checks covered LTR and Arabic RTL at 375, 768, 1024, 1440, and 1920 pixels with no horizontal document overflow. The copy interaction showed success and clipboard output matched the source after Windows newline normalization.

## Incomplete work

The source code is ready in the workspace but has not been deployed. Production hosting, asset delivery, route access, and database behavior were not checked. New upstream buttons will not appear automatically.

## Rollback

Remove the two catalog routes, controller, catalog/preview views, preview stylesheet and Vite entry, marketing links and translations, imported data, importer, license notices, catalog tests, and this task's documentation references. No database rollback, paid-service cleanup, or external-service rollback is required. Preserve unrelated work in the branch.
