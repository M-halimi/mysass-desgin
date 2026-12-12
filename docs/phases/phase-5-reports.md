# Phase 5 report: saved design-system reports

- **Status:** Tasks 5.1 and 5.2 are VERIFIED for immutable saved-design-system reports and authorized JSON/HTML downloads, including bounded summaries of persisted Phase 8 local comparisons.
- **Authorization:** ADR-0004, ADR-0008, and ADR-0031
- **Roadmap:** Phase 5 tasks 5.1-5.2

## Scope and plan

Phase 5 depends on data already persisted by the Design System Studio and Phase 8. Reports snapshot saved themes, tokens, components, published-version counts, and—when available—previously saved local-comparison summaries. Report history and downloads remain scoped to the authenticated workspace. The integration uses the existing snapshot JSON column and adds no migration. Report generation never reruns a comparison, scans a website, or claims accessibility certification.

## Delivered

- POST /reports/design-systems/{designSystem} creates a schema-versioned immutable snapshot from a visible, non-archived design system in the current workspace.
- GET /reports lists workspace report history; GET /reports/{report} displays one authorized snapshot.
- GET /reports/{report}/download/json and /download/html stream private, authorized downloads.
- Reports store canonical source data, a SHA-256 source identifier, summary counts, and explicit scope declarations. Editing the source later does not change an existing report.
- New schema-version-2 reports include at most the 10 newest saved comparisons for the same design system and workspace. Each entry includes its saved ID/time, validated source type, rule profile name/version/theme, result hashes, summary, no-scan scope, and up to 50 finding summaries. Total/included/omitted counts are explicit.
- Findings are projected to key, category, issue, severity, distance, and tolerance. Raw expected/actual values, full input payloads, baselines, and rule definitions are not copied into reports. Existing v1 reports remain readable and unchanged.
- The report detail view and standalone HTML localize the comparison section and dynamic scope notice in English, French, and Arabic. Existing JSON/HTML security headers and workspace Policies apply unchanged.
- HTML output escapes saved content, includes no scripts or remote resources, and sets CSP, nosniff, and private/no-store. English, French, and Arabic labels are included; Arabic standalone documents declare RTL direction.
- The authenticated Studio list and application navigation provide a report action and history entry point.

## Affected files and modules

- app/Actions/Reports/GenerateDesignSystemReport.php and `ComplianceComparison` model metadata
- app/Http/Controllers/DesignSystemReportsController.php
- app/Models/DesignSystemReport.php, app/Models/Workspace.php, and app/Policies/DesignSystemReportPolicy.php
- app/Providers/AppServiceProvider.php, routes/web.php, and database/migrations/2026_12_08_000013_create_design_system_reports_table.php
- resources/views/reports/, lang/en/reports.php, lang/fr/reports.php, lang/ar/reports.php, and tests/Feature/DesignSystemReportsTest.php
- PROJECT_STATUS.md, TASKS.md, ROADMAP.md, TESTING.md, KNOWN_ISSUES.md, CHANGELOG.md, ADR-0008/0031, and the Phase 5 handover.

## Database and rollback

The original report migration creates one table with workspace/source/creator foreign keys and indexes; it remains applied to local MySQL only. This follow-up changes only JSON snapshots and application code. Existing report rows are not modified. A rollback-only MySQL smoke generated a comparison plus a schema-v2 report, then rolled back and verified counts unchanged. The latest read-only check showed 43 tables, all 32 migrations `Ran`, two retained reports, and zero retained compliance comparisons. No production database was accessed.

During final review, the configured MySQL connection briefly returned error 2002 because the Laragon server process was stopped. The exact MySQL 8.4.3 binary was restarted with its existing Laragon config and data directory; read-only checks then reconfirmed 21 tables and 17 applied migrations. The separate MySQL80 8.0 Windows service was not started. No migration or data write was performed during this service restart.

Revert the report application module together. The migration's down() removes all report history, so do not execute it on a populated database without a reviewed export and backup.

## Security, performance, and breakage risks

- Workspace-scoped queries and Laravel Policies guard history, detail pages, creation, and each export.
- Historical snapshots add database storage proportional to saved design-system size and bounded local-comparison summaries. New summaries are capped at 10 results and 50 findings per result; no load/performance benchmark was run.
- Existing report downloads are private; there is no public share link, PDF rendering, website content, or audit score.
- Browser responsive review of the new pages was not completed. The tests verify translation, HTML escaping, RTL metadata, response headers, authorization, and workspace isolation, but do not replace visual browser review.

## Initial implementation verification evidence (2026-12-08)

| Command/check | Result |
|---|---|
| php artisan test --compact tests/Feature/DesignSystemReportsTest.php | PASS — 6 tests, 77 assertions |
| vendor/bin/phpstan analyse --memory-limit=512M --no-progress app/Actions/Reports/GenerateDesignSystemReport.php app/Http/Controllers/DesignSystemReportsController.php app/Models/DesignSystemReport.php app/Models/Workspace.php app/Policies/DesignSystemReportPolicy.php app/Providers/AppServiceProvider.php database/factories/WorkspaceFactory.php database/migrations/2026_12_08_000013_create_design_system_reports_table.php | PASS — 0 errors |
| vendor/bin/pint --test | PASS |
| PowerShell PHP lint over app, bootstrap, config, database, routes, and tests | PASS — 117 files |
| composer validate --strict --no-check-publish | PASS |
| php artisan route:list --name=reports | PASS — four authenticated report routes listed |
| php artisan view:cache and php artisan view:clear | PASS |
| npm.cmd run build | PASS — Vite production assets built |
| Rollback-isolated MySQL report smoke | PASS — real local MySQL 8.4.3 generated 1/28/3 counts; rollback verified; 0 report rows remain |
| php artisan migrate:status / db:show --counts | PASS, read-only — 17 migrations applied, 21 tables; local only |
| php artisan test --compact | FAILED — 77 passed, 2 failed, 504 assertions. The two failures are Settings page body assertions: Route::livewire returned HTTP 200 with an empty body for security settings. This is recorded as an open issue and is outside report files. |
| Full-project PHPStan | FAILED — 20 findings remain in existing Projects, Workspaces/Teams, and catalog code. The report-focused scope passes. |
| Responsive browser review | NOT RUN — no new browser captures or visual pass are claimed. |

The initial full test suite encountered corrupted, zero-filled generated Livewire compiled-class cache files. Only the generated storage/framework/views/livewire cache was cleared using Livewire's scoped compiler cache clearer; it regenerated during testing. No source files or database data were cleared. Later full-suite runs passed and did not reproduce the Settings route failures.

## Phase 5.2 follow-up verification: saved local comparison summaries (2026-12-11)

| Command/check | Result |
|---|---|
| `php artisan test --compact` | PASS - 163 tests / 1318 assertions |
| `php artisan test --compact tests/Feature/DesignSystemReportsTest.php` | PASS - 10 tests / 125 assertions |
| Report and compliance tests | PASS - 20 tests / 211 assertions |
| Scoped report/compliance PHPStan | PASS - 0 errors |
| Pint; PHP syntax | PASS - 392 non-vendor files |
| Blade cache/clear; report route list | PASS - 4 routes |
| `npm.cmd run build` | PASS |
| Rollback-only local MySQL report/comparison smoke | PASS - v2 report generated inside transaction and rolled back; relevant counts unchanged |
| Read-only MySQL status | PASS - 43 tables, all 32 migrations `Ran`, 2 retained reports, 0 compliance comparisons |
| Report responsive/keyboard/screen-reader review | NOT RUN - browser evidence unavailable |

Full-project PHPStan still has findings outside the scoped modules. MySQL 8.4.3 was accessed only in the local environment; no production database, website scan, provider, payment service, or deployment was used. See ADR-0031 and the 2026-12-11 handover.

## Remaining Phase 5 scope

Website audit reports, scan evidence, public report sharing, PDF export, and accessibility certification remain outside the authorized Phase 5 scope and their required gates. Phase 8 results remain local imported-token/fixture comparisons; no project URL is fetched.
