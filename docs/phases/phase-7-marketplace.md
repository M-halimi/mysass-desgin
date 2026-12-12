# Phase 7 - Curated marketplace and admin

**Updated:** 2026-12-09  
**Phase status:** VERIFIED for the approved local implementation scope; browser review remains pending

## Scope and decisions

Phase 7 implements a first-party catalog. Tenant-owned design-system rows remain private; marketplace products carry their own structured, versioned snapshots. Only curated FORMIQ material is present. Premium packages can be downloaded only after offline payment verification; live checkout, multi-vendor publishing, and production access remain outside the authorized scope.

See [ADR-0015](../decisions/ADR-0015-curated-marketplace-catalog.md) for the data boundary and preview-safety rules, and [ADR-0016](../decisions/ADR-0016-marketplace-admin-authorization.md) for platform-admin authorization and audit behavior.

## Task status

| Task | Status | Evidence and boundary |
|---|---|---|
| 7.1 Curated catalog, categories, details, AXIS/PURE/NASS demos | VERIFIED | Authenticated catalog and detail pages; category, search, access and sort filters; separate version snapshots; token/component/documentation specimens; working theme preview; NASS RTL preview; three seeded original demos. Automated Pest tests, route checks, Blade compilation and Vite build pass. Browser visual review is still pending. |
| 7.2 Search, filters, sorting, preview, favorites, license, entitlement, download history | VERIFIED | Search, category/access filters, sorting, interactive preview, version history and per-user favorites are implemented. Admins publish immutable versioned terms and upload private ZIPs. Customers accept the displayed terms hash; free orders create zero-charge entitlements, while premium orders require offline manual review. Every download checks workspace authorization, paid order, entitlement, accepted license hash, and package snapshot, then records a request. Browser review remains pending. |
| 7.3 Admin CRUD/publishing and activity logs | VERIFIED | Verified allowlist protects marketplace/category CRUD and publishing, actual metrics/activity/directories, protected single/bulk non-owner membership operations, local catalog/compliance switches, safe runtime/credential-presence status, read-only failed-job metadata, and download history. The append-only application security-event view records selected successful role, feature, marketplace/package, and billing changes. Denied attempts and tamper-proof forensic logging are explicitly outside this task. |

## Implemented behavior

- `/marketplace` and `/marketplace/{slug}` require a verified account.
- Published products only appear; drafts and products without a current version return 404 on detail pages.
- Categories, search, free/premium filters, curated/newest/name sort, and 12-item pagination are database-backed.
- Product details show the versioned snapshot, verified HEX color tokens, component definitions, typography sample, documentation, theme-switching preview, and version history.
- NASS content is original Arabic business UI and is rendered right-to-left. English, French and Arabic catalog interface strings are included.
- Favorites are unique per user/product. Saving/removing is idempotent and favorites filtering never returns another user's records.
- AXIS, PURE and NASS are marked as FORMIQ demonstrations. Their documentation says that reuse license, purchase, customer entitlement and download are unavailable. The seeded version history is only a catalog release record.
- `/admin/marketplace` is available only to verified users whose normalized email is in `FORMIQ_ADMIN_EMAILS`; the empty default denies access to every account. Admin edits preserve seeded demos as read-only, validate structured JSON, and create immutable product-version snapshots on publish.
- `/admin` and `/admin/permissions` use the same allowlist. Single and bulk role changes/removals use transactions and row locks, write a workspace activity event, repair the active workspace after removal, and leave ownership transfer to the existing owner flow. Bulk operations are limited to 50 selections and reject any owner-containing batch before writes. Overview statistics are actual database counts.
- `/admin/platform` shows actual runtime config, credential presence only, six named feature flags, and controls for the two local flags. Live scanning, AI-provider calls, payment processing, and visual monitoring are hard-locked off even if a row is edited directly. Feature changes are transactional and recorded with before/after booleans in platform activity.
- `/admin/failed-jobs` is read-only and selects only UUID, connection, queue, and failure time. Payload and exception fields are not rendered; retry/delete controls are absent. The page does not claim that the configured synchronous queue has processed asynchronous jobs.
- Category/product state changes, publishing, archive/delete decisions, and their activity rows use database transactions and row locks. Activity metadata is limited to event, slug, status, active flag, and version; product content and raw submitted JSON are not copied into the log. Deleting a product/category retains the activity record with a nullable subject reference.
- `/admin/security-events` is allowlist-protected and searchable by event, actor, workspace, or record ID. The append-only model rejects application-level update/delete attempts. It stores bounded fields and safe metadata, and deliberately omits IPs, user agents, payment references, credentials, and denied requests. It is not tamper-proof audit storage.

## Database impact and rollback

Migrations 000016-000024 are additive. The local Laragon MySQL 8.4.3 `formiq` database currently has all 28 migrations applied and 43 tables. The demo seeder created 3 categories, products, and versions; migration 000021 created 6 default feature-flag rows, and migration 000024 created an empty security-event table with no backfill. Existing users, workspaces, design systems, and reports were not modified. Production MySQL was not configured or contacted.

Rollback: preserve a backup; remove admin activities only after checking whether audit retention is required, remove favorites only after checking for user data, then remove catalog tables only after verifying no dependent records. For migration 000021, review/export changed feature states and platform activity before rolling it back; rollback drops both new platform tables. Do not run a global reset or destructive migration command.

## Verification

Latest evidence is recorded in `TESTING.md`: full Pest suite passed 142 tests/1125 assertions; focused Admin/security-event tests passed 17/139; marketplace/billing tests passed 22/259; focused PHPStan on changed application/migration files passed with 0 errors; Pint and 204-file PHP lint passed. Migration 000024 was applied locally and a MySQL insert smoke rolled back to zero rows. Blade cache, 32 admin routes, production asset build, 15 JavaScript tests, final diff checks, and MySQL table/count checks passed. Full-project PHPStan retains 16 existing findings in other modules. Browser review was not run; no screenshot or viewport measurement is claimed.

## Remaining work

The authorized Phase 7.1-7.3 local implementation scope is complete. Responsive browser/keyboard review remains pending. Continue the unfinished Phase 6 Studio milestones in roadmap order, then Phase 12 verification/deployment preparation. Keep live charges, vendor publishing, scanner access, and production deployment disabled until separately authorized and their gates pass.
