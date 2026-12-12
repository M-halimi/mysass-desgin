# ADR-0022: Admin security-event log

- Status: APPROVED under the user's 2026-12-08 Phase 7 marketplace/admin authorization
- Date: 2026-12-09
- Scope: Phase 7.3 selected privileged administrative changes

## Context

The existing workspace, marketplace, and platform activity records serve product history but do not consistently retain sensitive administrative changes such as old/new membership roles. The Admin Control Center needs a separately searchable record for selected successful privileged operations, while avoiding claims of forensic integrity that the application and database permissions do not provide.

## Decision

- Create `platform_security_events` with a unique event UUID, nullable actor/workspace links, bounded event/outcome/subject fields, small JSON metadata, and event/time, actor/time, and workspace/time indexes.
- Record successful membership role/removal actions (including old/new role or removed role), mutable feature-flag updates, marketplace administration/package uploads, billing plan changes, manual payment decisions, and credit adjustments.
- Write each event in the same database transaction as its operation so the log and state change commit or roll back together.
- Use the verified platform-admin allowlist for the read-only, searchable `/admin/security-events` page. Eloquent model listeners reject application-level update/delete operations.
- Restrict metadata keys and scalar value size; omit IP addresses, user agents, secrets, payment references, raw submissions, and customer content.
- State clearly in the UI and threat model that this is an application-level append-only record of selected successful actions. It does not log denied attempts, and database administrators can still alter rows.

## Alternatives considered

1. Treat the merged activity feed as a complete security record: rejected because some mutation context is missing and user events are mixed with product activity.
2. Log full request bodies, IPs, or user agents: rejected because the security value does not justify broad privacy exposure for this administrative scope.
3. Claim a tamper-proof audit trail from model callbacks: rejected; callbacks do not stop direct SQL or privileged database edits.
4. Add triggers, external log storage, or a paid audit service: deferred because this local product slice does not authorize new infrastructure or paid services.
5. Log every denied attempt: not included; that requires a separate threat/retention design and careful handling of unauthenticated requests.

## Security, performance, and cost

- The route is protected by authentication, email verification, and the deny-by-default platform-admin allowlist Gate.
- The logger enforces bounded event identifiers and a small scalar-only metadata shape, including key-name exclusions for common secret/content fields. Views escape metadata.
- Writes add one small indexed row only for selected privileged state changes and participate in the existing transaction. The page filters and paginates; no unbounded export is added.
- There is no external dependency or paid service. Table growth, retention, database-level immutability, alerting, and incident workflows need review before production.

## Dependencies and affected modules

Depends on the existing Laravel Eloquent/transaction and Admin Control Center authorization structure. Affected modules: `PlatformSecurityEvent`, `PlatformSecurityLogger`, Admin Control Center, marketplace/billing admin actions, package manager, routes, sidebar, admin views, EN/FR/AR strings, feature tests, `SECURITY.md`, `DATABASE.md`, `ARCHITECTURE.md`, and migration `2026_12_09_000024_create_platform_security_events_table.php`.

## Database impact and rollback

Migration 000024 adds one empty table and indexes; no records are backfilled. It was applied only to local MySQL 8.4.3. A test insert inside a MySQL transaction was visible before rollback and absent afterward. Production was not accessed.

The safe rollback is to remove the route and UI while retaining the table until the retention owner reviews populated event history. Dropping the table permanently removes the log and must not be done on a populated environment without export and retention review. Do not use global reset commands.

## Approval

ADR-0004 authorizes independent Phase 7 marketplace and admin modules. This decision does not authorize production changes, external log services, paid services, or deployment.
