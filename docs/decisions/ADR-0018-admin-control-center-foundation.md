# ADR-0018: Admin Control Center access and workspace-role operations

- Status: APPROVED under the user's 2026-12-08 independent-module authorization
- Date: 2026-12-08
- Scope: Phase 7.3 Admin Control Center foundation

## Context

Marketplace category/product administration existed, but the platform had no central overview, cross-workspace activity view, or support directory for users and workspaces. Platform access must remain explicit and separate from tenant membership roles.

## Decision

- Reuse the deny-by-default `FORMIQ_ADMIN_EMAILS` verified-account allowlist for a shared `access-admin` Gate. Keep `manage-marketplace` as the existing marketplace ability backed by that same Gate.
- Build overview counts from actual database rows only. Do not show estimated revenue, synthetic users, or fabricated audit volume.
- Provide searchable, sorted, paginated user and workspace directories with read-only detail views.
- Allow an authorized platform administrator to change or remove a non-owner workspace membership. Perform each mutation in a database transaction and lock the membership row. Record actor, workspace, event, and membership subject in the existing workspace activity stream.
- Support bulk change/remove on up to 50 selected memberships. Lock and validate the whole selection before applying any write; if a selected record is an owner or the selection changed concurrently, reject the entire transaction. Record one activity entry per changed membership.
- Preserve the existing ownership-transfer flow: this admin surface cannot promote a member to owner, demote an owner, or remove an owner. If a removed member's current workspace is the affected workspace, switch them to another existing membership or clear the active workspace.
- Do not let administrators edit the platform allowlist from the web application; it remains operator-controlled environment configuration.

## Alternatives considered

1. Add a database-stored global administrator role in this slice: deferred because it expands the privilege lifecycle and creates a recovery/last-admin problem. The established environment allowlist remains the explicit bootstrap control.
2. Allow platform administrators to change workspace ownership: rejected because the existing flow has dedicated transfer safeguards.
3. Delete users or workspaces directly from the overview: rejected because those actions may cascade customer data; they need dedicated lifecycle and retention policy.
4. Display guessed revenue, active usage, or scanner counts: rejected because no payment or scanner data exists.

## Security, performance, and dependencies

- Admin routes require authentication, email verification, and `access-admin`; writes repeat Gate authorization in the controller.
- User and workspace details expose platform records only to configured administrators. No client-supplied workspace scope is trusted for these support views.
- Membership roles are validated against the application enum; owner is excluded from editable roles and protected again after a transaction lock. Bulk actions are capped at 50 records and preflight the entire locked selection so owner inclusion causes a full rollback.
- Role changes/removals are recorded in the workspace activity table. The current schema stores event and subject references, not old/new role values; this remains a bounded activity log, not a tamper-proof security audit trail.
- Lists use bounded pagination, eager loading, and count queries. The global activity feed uses a union of existing activity sources and pagination.
- Dependencies: verified identity, existing workspace memberships and activity records, marketplace admin allowlist, and Phase 3 policy conventions. No new package or migration is introduced by this slice.

## Database impact and rollback

No migration is required. Admin role actions update/delete only the selected membership row, repair the affected user's active-workspace pointer, and append a workspace activity row in the same transaction. Existing projects, design systems, and other workspace data are retained. Revert code independently; do not reverse membership changes without reviewing the affected user/workspace state.

## Verification and limitations

Tests verify allowlist and verified-email authorization, real overview counts, activity source/search filtering, user/workspace search and details, role validation, owner protection, access removal, active-workspace repair, activity logging, and Arabic RTL. Responsive browser review is pending. This is a foundational Admin Control Center slice, not the full Phase 7.3 scope. Bulk actions were added in the 2026-12-09 continuation; local platform controls and read-only failed-job metadata are specified separately in ADR-0019. Broader business operations and dedicated security logs remain incomplete.

The user's written authorization covers this implementation. It does not authorize payment processing, paid services, production database changes, or production deployment.
