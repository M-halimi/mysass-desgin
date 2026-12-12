# Phase 10 - Provider-independent billing foundation

**Status:** VERIFIED for tasks 10.1 and 10.2. The module records billing state and manual payment review; it does not process money.

## Scope and implementation

- Added configurable plans with keyed entitlement definitions, integer minor-unit prices, currency codes, and immutable order/subscription snapshots.
- Added workspace plan and marketplace-product orders, offline manual payment records, customer history, and an allowlist-protected billing admin page for plan maintenance and payment review.
- Customers can submit a bounded offline payment method and optional external reference. Only an authorized platform administrator can verify/reject the record. Verification marks an order paid and activates/extends a subscription or grants a product entitlement in one transaction.
- Added row-locked workspace credit accounts and append-only transactions with idempotency keys, bounded adjustments, and a no-negative-balance rule. Entitlement lookups evaluate active workspace grants and active subscription snapshots.
- New workspaces start on the no-charge Free plan. Migration 000022 backfills the same plan to existing workspaces without creating orders, payments, credits, or direct grants.
- Added English, French, and Arabic billing views and admin controls. Offline order review is available; online checkout remains unavailable. Phase 7.2 consumes the billing entitlements for private licensed package downloads.

## Plan, risks, and affected modules

The implementation used additive tables and a provider-independent service layer. The main risks were duplicate submissions, paying for stale plan terms, concurrent credit changes, cross-workspace access, and accidental disclosure of payment references. Unique keys, row locks, immutable snapshots, workspace policies, admin gates, and restricted activity metadata address those risks. The plan renewal tests confirm the live subscription snapshot remains unchanged until payment verification.

Affected modules include `app/Support/Billing`, billing Eloquent models, `BillingController`, `BillingAdminController`, workspace creation actions, marketplace admin price validation, authenticated/admin Blade views, EN/FR/AR catalogs, routes, shared CSS, the billing feature tests, migration 000022, and the database/security/architecture/status documents.

## Database impact and rollback

Migration `2026_12_09_000022_create_billing_foundation_tables.php` creates eight additive tables and seeds the zero-price Free plan. It creates one active no-charge subscription per existing workspace. New workspaces receive that plan through the workspace creation actions. It does not create an order, payment, entitlement, or credit for those assignments.

Migration 000022 was applied to local Laragon MySQL 8.4.3 (`formiq`) only. The current schema has 43 tables and 28 migrations, including later marketplace fulfillment and admin security-event tables. Three existing workspaces have an active Free subscription; orders, manual payments, direct entitlements, credit accounts, and credit transactions remain empty after rollback-only smokes. Production was not accessed.

Rollback requires exporting and reviewing plan/subscription/order/payment/entitlement/credit history first. Migration down drops all eight billing tables and permanently removes those records. Never use `migrate:fresh` on retained data.

## Verification

| Check | Result |
|---|---|
| `php artisan test` | PASS - 142 tests / 1125 assertions in the latest combined marketplace/admin continuation |
| `php artisan test tests/Feature/BillingTest.php` | PASS - 10 tests / 97 assertions |
| `php artisan test tests/Feature/WorkspaceProjectTest.php` | PASS - 11 tests / 82 assertions |
| `php artisan test tests/Feature/MarketplaceCatalogTest.php` | PASS - 11 tests / 112 assertions |
| Focused PHPStan for changed billing/workspace/marketplace application code | PASS - 0 errors |
| PHP lint | PASS - 366 non-vendor PHP files |
| `php artisan migrate --pretend`, then local `php artisan migrate` | PASS - migration 000022 added eight billing tables; the current local schema has 28 migrations `Ran` |
| Local MySQL rollback smoke | PASS - default Free assignment, plan/manual payment fulfillment, credit grant, plan entitlement, product payment, and product entitlement |

Vite build, Blade cache, project-wide Pint, JavaScript regression suite, full PHPStan, and final `git diff --check` are recorded in the current `TESTING.md` entry after the final pass. Browser responsive/keyboard/screen-reader review was not performed. The local admin allowlist still controls the billing admin routes.

## Remaining scope

Live payment gateways, recurring charges, refunds, receipt uploads, and invoice/tax calculation remain unimplemented. Phase 7.2 now uses these entitlements for protected product downloads with explicit versioned license acceptance; premium purchases still depend on offline administrator verification.

## Key decision

See [ADR-0020](../decisions/ADR-0020-provider-independent-billing-foundation.md).
