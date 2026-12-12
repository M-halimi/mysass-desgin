# Phase 7.3 - Administrative security-event log slice

**Date:** 2026-12-09  
**Status:** VERIFIED for the selected-success security-event slice and Phase 7.3 task scope; browser review remains pending

## Delivered

- Added an append-only `platform_security_events` table with indexed event/time, actor/time, and workspace/time lookups.
- Added a bounded logger that accepts event identifiers and scalar metadata, rejects common secret/content metadata keys, and records only successful actions.
- Linked event writes transactionally to membership role changes/removals, feature-flag changes, marketplace administration and package upload, billing plan changes, manual payment decisions, and credit adjustments.
- Added `/admin/security-events` with allowlist authorization, text/date filtering, pagination, escaped metadata, and EN/FR/AR copy.
- Added model guards against Eloquent update/delete and tests for authorization, filtering, privacy exclusions, integration, and the app-level immutability behavior.

## Plan, risks, affected files, and impact

The gap was incomplete old/new context in the existing activity feed for sensitive administrator operations. The change is additive and writes one bounded event row in the state-change transaction. The main risks were secret leakage, incorrect transaction ordering, overclaiming forensic guarantees, and cross-admin exposure. Key validation, selected allowlisted metadata, transactional writes, explicit scope wording, and the existing admin Gate address those risks.

Affected modules include a new security-event model/logger/migration, Admin Control Center and billing/marketplace mutation paths, package manager, routes, sidebar, translated view, tests, and security/database/architecture/status documents. Migration 000024 adds one empty table; no retained application rows were backfilled. It was applied to local MySQL only. A transactional MySQL smoke inserted one event then rolled it back to zero rows.

Rollback should first disable the page/route and retain event rows until a retention review; dropping a populated log loses evidence. There are no database triggers or external audit services. Denied attempts, IP/user-agent collection, tamper-proof integrity, alerting, retention automation, and incident procedures are not implemented.

## Verification

`php artisan test --compact` passed 142 tests/1125 assertions. The focused security/admin suites passed 17 tests/139 assertions. Focused PHPStan for changed app/migration files passed with 0 errors; Pint and PHP lint across 204 files passed. Migration 000024 is applied on local MySQL and the smoke rolled back cleanly. The route uses the verified admin gate; Blade cache, 32 admin routes, Vite build, JavaScript suite, and MySQL checks passed. Full-project PHPStan retains 16 unrelated existing findings. Browser review was not run; see `TESTING.md`.

## Decision

See [ADR-0022](../decisions/ADR-0022-admin-security-event-log.md). Remaining Phase 6 Studio work is next in roadmap dependency order; denied-attempt capture and forensic integrity are outside the approved Phase 7.3 task.
