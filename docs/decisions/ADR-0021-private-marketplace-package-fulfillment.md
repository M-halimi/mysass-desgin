# ADR-0021: Private marketplace package fulfillment

- Status: APPROVED under the user's 2026-12-08 independent-module authorization
- Date: 2026-12-09
- Scope: Phase 7.2 license snapshots, package storage, order fulfillment, and protected downloads

## Context

The curated catalog previously exposed only previews. Phase 10 established offline orders and workspace entitlements; Phase 7.2 needs a safe way to grant reusable packages without exposing public paths or implying that demo products are licensed. Live charges and vendor publishing remain unauthorized.

## Decision

- Require administrators to enter explicit license identifier, name, version, and terms when publishing each non-demo product version. Store terms with a SHA-256 digest; later versions receive new immutable terms.
- Require an administrator to upload one ZIP for the current published version. Validate ZIP extension/MIME and the 50 MB bound, generate the storage path, keep the file on the private `marketplace_packages` disk, compute SHA-256, and never extract it.
- Require the customer to accept the displayed license hash when creating an order. The order snapshots the product version, price, license digest, and package digest. Replays must match the exact order/terms.
- Free products produce a zero-charge paid order and workspace entitlement. Premium products remain pending until a verified allowlisted administrator reviews an offline payment record through the existing Phase 10 service.
- Check authenticated workspace access, paid order, active entitlement, accepted license hash, product/version/package snapshots, and private file presence on each download request. Stream the file privately with `no-store` and `nosniff`; record a request event without claiming the transfer completed.
- Keep demo catalog records preview-only and create no license or entitlement by seeding.

## Alternatives considered

1. Store packages in public assets or expose direct object URLs: rejected because those paths bypass workspace entitlement checks and revocation.
2. Extract uploaded archives: rejected because archive paths and contents are untrusted and extraction is unnecessary for delivery.
3. Infer license terms for seeded demos or existing product versions: rejected because no legal grant can be inferred.
4. Mark a premium order paid from the customer request: rejected; only an allowlisted administrator may verify offline payment.
5. Add a live payment gateway or automatic catalog sync: rejected by the authorization boundary.

## Security, performance, and cost

- Authorization is checked on every request; a cached URL is never issued. Downloads are workspace-scoped and the package disk is outside the public root.
- Hash snapshots bind the accepted terms and package bytes to the order. Hashes identify content; they are not digital signatures.
- Uploads are bounded to 50 MB, stored without extraction, and streamed from local private storage. ZIP malware scanning, object storage, retention automation, and production backup policies are not implemented.
- Request history does not prove the browser received all bytes and stores no IP address or user agent.
- No additional package, paid service, external provider, or live payment processing is used. The local filesystem consumes hosting storage quota; production capacity and backup behavior remain unverified.

## Dependencies and affected modules

Depends on the existing Phase 10 order/payment/entitlement foundation and Phase 7 catalog/version models. Affected code includes marketplace license/package/acceptance/download models, `BillingManager`, marketplace and billing controllers, private disk configuration, admin/customer Blade views, routes, EN/FR/AR strings, tests, and the four-table migration `2026_12_09_000023_create_marketplace_fulfillment_tables.php`.

## Database impact and rollback

Migration 000023 adds four tables without backfill. It was applied only to local Laragon MySQL 8.4.3 `formiq`; migration state now includes later changes, with 28 migrations and 43 tables. Local rollback-only MySQL smoke confirmed free-order, acceptance, entitlement, and download-request relationships, leaving no test rows. Production was not contacted.

Before removing or rolling back migration 000023 in any populated environment, export and review license acceptance, package, order, entitlement, and download history. Dropping the tables loses legal and fulfillment records. For a code rollback, first disable fulfillment routes and preserve packages/records until retention is reviewed; do not run `migrate:fresh` or `db:wipe` on retained data.

## Approval

ADR-0004 authorizes Phase 7 curated marketplace/admin and Phase 10 provider-independent billing foundations. No live gateway, public package path, vendor publishing, production database change, or deployment is approved.
