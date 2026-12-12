# ADR-0016: Marketplace administration authorization and lifecycle

- Status: APPROVED within the user authorization recorded in ADR-0004
- Date: 2026-12-08
- Scope: Phase 7.3 marketplace category/product management and release activity

## Context

The curated marketplace needs a safe first-party publishing workflow. Existing demo catalog entries are platform-owned reference content. Customer workspace design systems remain private and are not editable through this workflow. The user authorized a broader Admin Control Center, but this slice must not imply that user management, billing administration, or the complete center is finished. No production database or live payment operations are authorized.

## Decision

- Authorize marketplace administration through a comma-separated `FORMIQ_ADMIN_EMAILS` configuration allowlist. Normalize by trimming and lowercasing. Require an authenticated and verified account. An empty or unset list denies access to every user.
- Protect every admin route with authentication, email verification, and the `manage-marketplace` Gate. Also authorize at controller entry so direct controller calls cannot bypass the route boundary.
- Support category CRUD, product draft create/edit, immutable version publishing, published-product archive, and empty unpublished-draft deletion. Keep seeded AXIS/PURE/NASS products read-only.
- Validate bounded structured snapshot/documentation JSON; render text escaped and do not accept or execute product-supplied HTML/JavaScript.
- Use database transactions and row locks for state changes and enforce state/category checks against the locked rows. Keep publish versions immutable after insertion.
- Record marketplace admin activity with nullable actor/product/category references and limited event metadata. Never copy raw forms, product snapshots, credentials, or customer workspace data into the log. Subject/actor deletion preserves the event row and clears its nullable foreign key.
- Keep live checkout, downloads, premium grants, multi-vendor publishing, and production operations disabled. Access fulfillment depends on Phase 10.

## Alternatives considered

1. Promote all authenticated users or a hard-coded email: rejected because it creates a default privilege path and ties authorization to source code.
2. Add a global role/permissions subsystem in this slice: deferred because the full Admin Control Center and role management are broader work. The allowlist provides a bounded, configuration-only first-party control while granting no database-admin editing UI.
3. Reuse tenant `design_systems` for marketplace products: rejected because lifecycle and authorization differ and could expose customer data.
4. Store full submitted JSON in audit records: rejected because it duplicates content and can leak customer-authored or sensitive text into a broader log.

## Security, performance, and cost

- Access is deny-by-default and verified at both route and controller boundaries. The allowlist is static configuration; production administrators must be chosen explicitly in deployment configuration and never stored in this repository.
- Admin listing is paginated and eager-loads needed relationships. JSON inputs are byte-bounded and field-validated. Writes use row locks and transactional activity insertion to prevent stale state changes from producing inconsistent published versions.
- Admin activity uses indexed event/date and product/date lookups. It stores no raw product text or JSON. Actor and subject IDs become nullable when parents are deleted so historical events remain.
- No external service, paid dependency, additional network request, or ongoing service cost is introduced.

## Affected modules and database impact

- Additive migration `2026_12_08_000018_create_marketplace_admin_activities_table.php` creates one activity table. It changes no existing user, workspace, product, or design-system table.
- Local MySQL `formiq` was verified as `APP_ENV=local` before applying the migration. All 22 migrations report `Ran`; the schema has 26 tables. The activity table currently has zero rows. No production database was contacted.
- Code includes admin configuration and Gate, controller, routes, marketplace activity model, admin views/translations, navigation, CSS, feature tests, and governance docs.
- The broader Admin Control Center (users/workspaces/permissions, plans/purchases, settings/feature flags/security logs/failed jobs), entitlement administration, and bulk actions remain incomplete.

## Dependencies and future replacement

- Product access/license fulfillment depends on the provider-independent Phase 10 entitlement model and private package storage authorization.
- A database-backed role/permission system may replace or extend the email allowlist when the platform's membership lifecycle and super-admin recovery path are designed. Preserve explicit verification, route-plus-action authorization, and activity records in that migration.

## Migration and rollback

- Migration 000018 is additive and reversible. Roll it back only after checking audit-retention requirements and confirming no activity rows need to be preserved. It currently contains zero rows.
- Code-only rollback removes the marketplace admin routes, Gate/config/view/controller/model, feature tests, and navigation. Restore the previous build if needed. Leave the catalog and customer data intact.
- Disable admin access immediately by clearing `FORMIQ_ADMIN_EMAILS` and refreshing cached configuration. Never use `migrate:fresh`, `db:wipe`, or a production database command for this module.

## Approval

The work is within the user's 2026-12-08 authorization for Phase 7 marketplace/admin scope. It does not authorize production database changes, live payment processing, paid services, deployment, or external providers.
