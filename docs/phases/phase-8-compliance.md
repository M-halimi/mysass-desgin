# Phase 8 - Local compliance comparison

**Updated:** 2026-12-08  
**Phase status:** VERIFIED for the local comparison scope; browser review pending

## Scope and decisions

Phase 8 tasks 8.1-8.2 compare saved design-system baselines with user-pasted token data or local measurement fixtures. They do not visit project URLs, run browser captures, or claim accessibility certification. See [ADR-0017](../decisions/ADR-0017-local-compliance-engine.md).

## Implemented behavior

- Workspace-owned immutable compliance profile versions store expected values, tolerance configuration, root font normalization, and issue severity.
- Deterministic comparisons cover colors, typography, spacing, radius, and component configuration. Imported JSON and local fixtures are bounded and validated; no arbitrary script or URL is run.
- Result records preserve the profile version, source hash, result hash, generated time, issue list, summary, and explicit no-scan/no-capture/no-certification states.
- History, detail pages, and private JSON downloads are authorized through workspace-scoped queries and policies.
- English, French, and Arabic UI copy is included, with RTL and theme assertions in feature tests.

## Database impact and rollback

Migrations 000019/000020 add `compliance_rule_sets` and `compliance_comparisons`. Both are additive and include workspace/system/profile foreign keys and version indexes. Local MySQL 8.4.3 `formiq` reports 24 migrations and 28 tables. A rollback-isolated insert smoke exercised a saved design system and returned 31 supported checks with 100% for the fixture; the transaction rolled back and both new tables remained empty. Production MySQL was not accessed.

Rollback only after checking for user-created profile/result records. Preserve stored evidence; do not drop populated tables automatically.

## Verification

- `php artisan test --compact tests/Feature/ComplianceTest.php tests/Unit/ComplianceComparisonEngineTest.php`: PASS, 10 tests / 86 assertions.
- Full current suite: PASS, 121 tests / 892 assertions.
- Compliance-scoped PHPStan: PASS, 0 errors.
- Pint, PHP lint, Blade cache, route listing, Vite production build, and `git diff --check`: PASS in the current project verification run.
- Rollback-isolated MySQL write smoke: PASS; no rows retained.

The engine's color distance is not WCAG contrast and its summary is not a certification. No scan, page measurement, external fetch, or accessibility assessment is claimed. Browser layout/keyboard review remains pending.

## Remaining work

The source inputs for 8.1-8.2 are implemented. New Phase 5 schema-version-2 reports can include bounded summaries of previously saved results for the same design system/workspace; they omit raw inputs and do not rerun comparisons. Live measurement ingestion remains blocked by Phase 1. See ADR-0031 and the Phase 5 report.
