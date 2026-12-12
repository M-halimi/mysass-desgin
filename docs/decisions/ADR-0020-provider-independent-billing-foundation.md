# ADR-0020: Provider-independent plans, manual payments, entitlements, and credits

- Status: APPROVED under the user's 2026-12-08 independent-module authorization
- Date: 2026-12-09
- Scope: Phase 10.1-10.2 and the minimum customer/admin interfaces needed to operate the local billing records

## Context

Phase 10 is authorized to establish configurable plans, purchases/subscriptions, manual payment verification, workspace entitlements, and idempotent credits. A real payment gateway, charge, paid API, production database change, or public deployment is explicitly outside the authorization. Marketplace premium fulfillment depends on these server-side records.

## Decision

- Store plan definitions and named plan entitlements in `billing_plans` and `billing_plan_entitlements`. Prices are integer minor units with ISO-style currency codes. Seed only a zero-price Free plan; do not invent paid plans or revenue.
- Represent a marketplace item or plan signup/renewal as an immutable-term `billing_order` with a unique client idempotency key and a JSON snapshot of the selected product/plan terms.
- Let workspace owners/administrators submit an offline manual payment record for a pending order. A record contains amount/currency, a bounded method and optional external reference; there is no file upload or gateway call. A configured platform administrator must review it.
- Verify manual payments under a transaction and row lock. A verified payment marks its order paid and either grants a marketplace entitlement or starts/extends a workspace subscription. Rejected records leave the order pending so a corrected manual payment may be submitted.
- Snapshot plan entitlements onto each subscription so plan edits affect only new periods. Store direct workspace entitlements with source and idempotency key. Resolve effective access server-side.
- Maintain a workspace credit account and append-only credit transaction rows. Lock the account, reject a balance below zero, update the balance and ledger in one transaction, and enforce unique idempotency keys. Plan credits are granted only from an actual paid/manual-verified order.
- Provide workspace-scoped `/billing` history and `/admin/billing` plan/payment operations. Customer forms create records only; they never mark a payment verified. No gateway, automatic recurring charge, refund, or fabricated analytics is included.
- Assign the no-charge default plan to each new workspace and backfill an active Free subscription for each existing workspace when the additive migration runs. This creates no order, payment, credit, or purchase record.

## Alternatives considered

1. Add a live payment provider now: rejected by the explicit authorization boundary.
2. Treat a submitted reference or customer click as paid: rejected; only an authorized manual reviewer may verify a record.
3. Store all plan permissions as mutable JSON on the plan row: rejected in favor of keyed plan-entitlement records plus immutable subscription snapshots.
4. Keep only a derived credit balance: rejected because safe concurrent debits need a lockable account row; the ledger remains the source evidence and `balance_after` supports reconciliation.
5. Store full receipts in public/local disk: rejected for this slice because no private evidence-retention/upload flow is approved or needed to record an offline reference.

## Security, performance, and dependencies

- Workspace billing pages require verified authentication, a current workspace, and owner/administrator authorization for purchases and payment submissions. Every query is constrained to that workspace.
- Admin plan and payment review actions reuse the deny-by-default verified-email allowlist Gate. Review status cannot be changed by the customer.
- Lock the billing order/payment/subscription/account in a consistent transaction; database uniqueness is the final duplicate guard. Activity metadata contains IDs, event, status and amount/currency only, never payment references or proof content.
- Store integer minor units; never use floating-point currency math. Plan/order snapshots preserve the originally agreed price and features.
- Workspace removal nulls historical workspace references rather than deleting payment/credit history. User references null on user deletion; order and subscription snapshots remain.
- No new package, paid service, network request, queue worker, or provider credential is required. Queries are indexed by workspace, status, date, order and idempotency keys.

## Database impact and rollback

Migration `2026_12_09_000022_create_billing_foundation_tables.php` is additive and creates eight tables: plans, plan entitlements, subscriptions, orders, manual payments, workspace entitlements, credit accounts, and credit transactions. It seeds only the default Free plan and backfills one no-charge active subscription per existing workspace. The backfill creates no orders, payments, credits, or direct entitlements. New workspaces receive the Free subscription through the workspace creation actions.

Before rolling back any populated environment, export and review plans, order/payment history, subscriptions, entitlements and ledgers; migration down drops all eight tables and loses billing history. The authorized local migration target is the developer's local MySQL database only. Production must not be contacted.

## Verification and limitations

Feature coverage verifies workspace authorization, admin allowlist, default Free assignment, plan renewal snapshots, exact price/currency snapshots, pending/verified/rejected payment transitions, replay protection, product and plan entitlements, bounded non-negative credit changes, localization, and no gateway claims. A local MySQL rollback smoke verifies manual payment fulfillment and its transaction/JSON/FK behavior. Live charges, refunds, automated recurring charges, tax/invoice calculation, receipt uploads, and production deployment remain unimplemented.
