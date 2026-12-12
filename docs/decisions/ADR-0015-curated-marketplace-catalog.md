# ADR-0015: Curated marketplace catalog and preview snapshots

- Status: APPROVED within the user authorization recorded in ADR-0004
- Date: 2026-12-08
- Scope: Phase 7 catalog foundation and original demonstration systems

## Context

FORMIQ needs a first-party catalog for curated design systems. Existing `design_systems` rows belong to customer workspaces and must not become a public product source. The first catalog also needs original AXIS, PURE, and NASS examples, version records, working previews, categories, search, and personal favorites. Checkout, paid services, and production database access are not approved.

## Decision

- Store catalog categories, products, and immutable published-version snapshots in separate marketplace tables. Do not reference or expose a customer workspace design system from a product page.
- Treat the catalog as first-party and administrator-curated. Seed only the three original FORMIQ demonstrations. Re-running the seeder updates those records idempotently and does not create purchase, entitlement, license-grant, or download records.
- Render component examples from escaped text and structured tokens. Do not store or execute catalog HTML/JavaScript. Validate HEX values before placing them into CSS custom properties, and constrain preview direction and product classes.
- Require authenticated, verified users for catalog browsing and saving favorites. Store favorites in a unique user/product pivot and apply favorites filtering to the current user only.
- Keep access level and price metadata for future free/premium products, but do not offer checkout or downloads. Demo descriptions explicitly say no reuse license or customer entitlement was issued.
- Treat license fulfillment, entitlements, and download history as unfinished work that must use the authorized Phase 10 entitlement foundation before any premium package becomes available.

## Alternatives considered

1. Publish tenant-owned `design_systems` directly: rejected because workspace ownership, deletion, edits, and authorization do not match marketplace product lifecycle and risk cross-tenant disclosure.
2. Keep all product content in static JSON: rejected because categories, publish state, and product-version history need database queries and later admin workflows.
3. Build a payment/download flow now: rejected because real payment is out of scope and no entitlement/download authorization path is verified.

## Security, performance, and cost

- Published-state checks apply to both listing and detail/favorite mutations. Route access is behind `auth`, `verified`, and locale middleware.
- Catalog text is escaped by Blade. Preview CSS colors accept only bounded hexadecimal color strings; malformed data falls back to safe values. Preview markup contains no executable customer-supplied content.
- Favorites are private to the current user. The database enforces one favorite per user/product pair and cascades removal with either parent.
- Listing uses indexed published/category/sort columns, category eager loading, bounded pagination, and SQL-level filtering. No external provider or paid service is used.
- Catalog snapshots duplicate structured data by version so later edits cannot rewrite an already published version silently.

## Data and affected modules

- Additive migrations 000016 and 000017 create categories/products/product versions and favorites. They do not change workspace, design-system, report, or user rows.
- At the initial catalog implementation, local MySQL `formiq` had 25 tables and 21 applied migrations. The demo seeder created 3 categories, 3 products, and 3 version-one records; favorite count was 0. Migration 000018 later added marketplace administration activity; see ADR-0016 for the current 26-table/22-migration state. No production database was contacted.
- Affected code includes marketplace models/controller/routes/views/translations, `User` favorites relationship, the database seeder, sidebar navigation, product-preview CSS, feature tests, architecture/security/status documents, and the task tracker.

## Migration and rollback

- Migrations are reversible and additive. Migration 000017 can be rolled back alone only after checking whether users have created favorites. Rolling back migration 000016 removes product catalog and version data; retain a database backup and verify no dependent records exist first.
- A code-only rollback removes catalog routes, controller/models/views/translations/styles/navigation, tests, and documentation. Keep existing user data and all previous uncommitted project changes.
- Never use `migrate:fresh`, `db:wipe`, or production database commands for this module.

## Approval

ADR-0004 records the user's approval for a curated first-party marketplace and AXIS/PURE/NASS demonstrations. This decision does not authorize live payments, premium downloads, multi-vendor publishing, production schema changes, or deployment.

## Approved follow-up: private package fulfillment (2026-12-09)

The subsequent Phase 10 authorization established provider-independent orders and entitlements, and Phase 7.2 now supports explicit versioned license acceptance, free no-charge fulfillment, offline-reviewed premium orders, private package storage, and workspace-authorized downloads. This follow-up does not connect a payment gateway or make demo products downloadable. See [ADR-0021](ADR-0021-private-marketplace-package-fulfillment.md) for the implementation boundary and rollback.
