# Phase 12 report: verification and deployment preparation

**Date:** 2026-12-12
**Status:** IN_PROGRESS
**Authorization:** ADR-0004
**Tasks:** 12.1 local security/regression/responsive/performance/build checks; 12.2 deployment artifacts and runbooks without deployment

## Scope and plan

Phase 12 is limited to local verification and documentation. This slice aligns CI with the application's declared PHP floor, fixes type and validation issues found by full-project static analysis, records a conditional Hostinger runbook, and measures compiled asset output. The exact Hostinger account is unavailable. No production deployment, production DB connection, migration, live payment, scan, provider, or paid service is authorized or performed.

## Changes

- Updated GitHub Actions from PHP 8.3 to PHP 8.4 to satisfy `composer.json`'s `^8.4` constraint. Added a 1G limit to the full PHPStan command; the default 128M process had exhausted memory before completing analysis.
- Fixed the underlying full-project PHPStan findings: port range validation now rejects port 0 without relying on an incorrect inferred range; workspace invitation/membership model docs describe their enum and date casts; ownership transfer loads one workspace model; the Project model no longer declares an unused factory trait; the token-layer migration reads the guaranteed schema metadata keys directly.
- Added regression coverage for project URLs using ports 0 and 65536.
- Changed `.env.example` from synchronous to database queues, matching the approved application architecture and existing queue migrations. The ignored local `.env` was not changed; `phpunit.xml` continues to isolate feature tests on SQLite with sync queues.
- Updated `DEPLOYMENT.md`, README, verification/status docs, and added a draft Hostinger runbook. The runbook keeps the plan check, production database changes, and deployment explicitly gated.

## Verification evidence

| Command / check | Result |
|---|---|
| `composer ci:check` | PASS - Pint; PHPStan 0 errors; Pest 165 tests / 1364 assertions |
| `composer validate --no-check-publish` | PASS |
| `composer check-platform-reqs` | PASS - workstation PHP 8.5.6 and locked package requirements |
| `node --test --test-isolation=none tests/javascript/*.test.mjs` | PASS - 28 / 28 |
| PHP syntax over app/bootstrap/config/database/routes/tests/public and `artisan` | PASS - 191 files |
| `php artisan route:list --except-vendor --json` | PASS - 101 routes |
| Route/event/view cache rehearsal | PASS - caches built and then cleared |
| `php artisan db:show` and `php artisan migrate:status` | PASS - read-only local MySQL 8.4.3; 43 tables, all 32 migrations `Ran` |
| `npm.cmd run build` | PASS - Vite production build; app CSS 759.6 KB raw / 87.7 KB gzip; app JS 146.0 KB raw / 42.7 KB gzip |
| Responsive/RTL visual review and page-performance audit | NOT RUN - browser tooling was unavailable; asset sizes are not a page-performance score |
| Dependency advisory-feed audit | NOT RUN - no registry advisory result was produced in this local check |
| Hostinger plan/runtime, cron, mail, backup/restore, and production health checks | NOT RUN - exact account and production access unavailable |

The Composer CI run uses the workstation's PHP 8.5.6; the workflow is configured for PHP 8.4, but GitHub Actions was not run from this workspace. Pest uses SQLite `:memory:`. The stopped local Laragon MySQL 8.4.3 process was restarted; `db:show` and `migrate:status` then passed read-only. No MySQL migration or data write occurred, and the ignored local `.env` was not changed. The local MySQL target remains the developer's database only.

## Affected files and impact

- Runtime/type safety: `app/Actions/Projects/NormalizeProjectUrl.php`, workspace invitation/membership models, `app/Http/Controllers/TeamController.php`, `app/Models/Project.php`, and migration `2026_12_09_000025_add_design_system_token_layers.php`.
- Regression: `tests/Feature/WorkspaceProjectTest.php`.
- CI/runtime defaults: `.github/workflows/tests.yml`, `composer.json`, `.env.example`.
- Documentation: `README.md`, `DEPLOYMENT.md`, `TASKS.md`, `ROADMAP.md`, `PROJECT_STATUS.md`, `TESTING.md`, `KNOWN_ISSUES.md`, `CHANGELOG.md`, this report, runbook, ADR-0033, and handover.
- No database schema/data impact, production network request, or package dependency change.

## Risks and remaining work

Phase 12 remains IN_PROGRESS. DS-01/DS-10 Studio browser, responsive, keyboard, screen-reader, RTL visual, and page-performance review remains outstanding; launching local Chrome failed with Windows `Access is denied`. The Vite output has a 759.6 KB raw app stylesheet; the build reports 87.7 KB gzip. This is recorded for follow-up, not declared a performance pass/fail budget. No online dependency-advisory scan, production host check, backup restore, cron execution, email-delivery check, or production smoke test was run.

## Rollback

Revert the Phase 12 changes by file/module: restore the prior CI PHP version and Composer script, `.env.example` queue default, project/workspace validation and typing edits, and associated docs. No database rollback is required. Preserve all unrelated, pre-existing uncommitted work; do not stage, commit, reset, or discard it.
