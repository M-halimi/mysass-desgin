# ADR-0019: Safe platform controls and failed-job visibility

- Status: APPROVED under the user's 2026-12-08 independent-module authorization
- Date: 2026-12-09
- Scope: Phase 7.3 Admin Control Center continuation

## Context

The Admin Control Center had no way to see its runtime configuration or safely enable/disable completed local modules. Operators also lacked a safe view of Laravel's failed queue records. The authorized roadmap permits local catalog/compliance operations but continues to gate live scanning, AI-provider calls, payments, and visual monitoring.

## Decision

- Add six application-known global flags: `marketplace_catalog`, `local_compliance`, `live_scanning`, `ai_provider_calls`, `live_payment_processing`, and `live_visual_monitoring`.
- Store flag state in `platform_feature_flags`; seed catalog/compliance as enabled and the four live integrations as disabled. Only catalog/compliance are mutable through the UI. The application hard-returns false for all configured non-mutable keys, even if their database rows are set true.
- Enforce mutable flags in route middleware for the catalog and compliance pages/actions. Navigation visibility is only presentation; middleware enforces direct requests.
- Record each actual flag transition transactionally in `platform_admin_activities` with actor, key, prior state, and new state. Do not log secrets or user-authored content.
- Add `/admin/platform` to display environment, debug boolean, queue connection/driver/name, mail driver, storage disk, and failed-job count. For Postmark, Resend, and SES, show only credential presence booleans; never render credential values or imply that a service is operational.
- Add `/admin/failed-jobs` as a read-only list of UUID, connection, queue, and failure time. Do not select, render, retry, or delete payloads/exceptions.
- Reuse the existing verified-email `access-admin` Gate. Keep the default administrator allowlist empty.

## Alternatives considered

1. Make all six flags editable by administrators: rejected because the live integrations lack their separately approved security/provider foundations.
2. Rely only on navigation hiding: rejected because an administrator or user can request a URL directly; route middleware must enforce the switch.
3. Show failed-job exception/payload text or add retry/delete: deferred because payloads can contain private data and the app has no verified asynchronous job handlers or recovery lifecycle.
4. Display environment secrets for troubleshooting: rejected; a boolean presence indicator is sufficient and avoids exposing credentials.
5. Keep flags only in `.env`: rejected for the two local modules because an authorized operator needs an immediate, audited on/off switch without changing static deployment configuration.

## Security, performance, and dependencies

- Every admin page remains behind authentication, verified email, and the explicit allowlist Gate. Flag writes include CSRF protection, validation, allowlisting, row locking, and a database transaction.
- The flag manager accepts only keys in `config/features.php`; unrecognized and non-mutable keys resolve to false. A long-lived service singleton is not used, so one worker's resolved state cannot remain cached across separate requests.
- Route guards return 404 when a local module is off. Marketplace administration stays reachable for an authorized administrator to turn the catalog back on.
- The failed-jobs query selects only four safe columns and paginates at 25 rows. Credential checks return booleans only.
- No new package, provider connection, payment processor, queue worker, or external network request is introduced.
- New schema dependencies are only existing `users` for nullable updater/actor foreign keys and Laravel's existing `failed_jobs` table.
- `platform_admin_activities` is an application operations log, not tamper-proof security audit storage. Workspace membership activity still lacks before/after role values; broader security logs remain future work.

## Database impact and rollback

Migration `2026_12_09_000021_create_platform_feature_flags_and_admin_activities.php` is additive. It creates two tables and six flag rows. It does not edit existing tenant records. It has a `down()` method that drops both tables.

Before rolling it back on any database, export/review the current feature states and activity retention requirement. Restore the approved config defaults or keep the application code that depends on the new tables in sync; do not run a global reset. The migration was applied only to the developer's local MySQL `formiq` database. Production was not accessed.

## Verification and limitations

Six platform-settings feature tests verify allowlist access, flag transitions and activity metadata, hard-locked integrations, route disabling, credential redaction, failed-job data minimization, and French/Arabic rendering. Local migration evidence is recorded in `TESTING.md`. Responsive browser, keyboard, and screen-reader review is still pending. This ADR does not authorize live scanning, AI calls, payment processing, visual monitoring, production database changes, or deployment.
