# Phase 7.2 - Licensed marketplace fulfillment

**Date:** 2026-12-09  
**Status:** VERIFIED for local implementation and recorded automated/MySQL checks

## Delivered

- Product versions can carry immutable administrator-entered license terms and a terms hash.
- Administrators can upload one bounded ZIP package for a current published non-demo version. The server generates the path, stores bytes on the private disk, records the size/checksum, and never extracts the archive.
- Customers accept the current terms hash when ordering. Free orders create a no-charge paid order and workspace entitlement; premium orders remain pending for offline manual payment review.
- Every download verifies workspace access, paid order, entitlement, accepted terms hash, current version/package snapshots, and file presence, then streams privately and records a download request.
- Customer and admin request histories are available. They record requests, not successful transfer completion.

## Plan, risks, affected files, and impact

The work connected the Phase 10 billing/entitlement foundation to the existing Phase 7 catalog. The main risks were public package leakage, stale consent, forged free/premium state, cross-workspace downloads, unsafe archive extraction, and duplicate orders. Server-side path generation, private storage, content hashes, immutable terms, workspace authorization, manual payment review, idempotency, and request-time checks address these risks.

Affected files include marketplace and billing controllers/models/services, private disk config, migration 000023, customer/admin Blade views, routes, EN/FR/AR translations, CSS, tests, README, architecture/security/database/deployment/status docs, and ADR-0021.

Migration 000023 adds four tables without backfill. It is applied to local MySQL only. The migration can be rolled back only after reviewing license/package/order/acceptance/download history; the preferred code rollback disables routes and retains records/files.

## Verification

See the latest Phase 7 continuation section in `TESTING.md`. The full Pest suite passed 142 tests/1125 assertions; focused marketplace/billing tests passed 22/259. Private download and free-fulfillment MySQL transaction smoke from the preceding 7.2 delivery rolled back with no records left. Browser layout/keyboard/screen-reader review remains NOT RUN. Live checkout, package malware scanning, and production storage controls remain unavailable.

## Decision

See [ADR-0021](../decisions/ADR-0021-private-marketplace-package-fulfillment.md). Online payment processing and multi-vendor publishing remain outside the approved scope.
