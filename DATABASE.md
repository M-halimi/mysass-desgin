# FORMIQ database proposal

**Target:** MySQL with utf8mb4, Eloquent, foreign keys, and workspace-scoped records. The ERD remains the logical target; the implementation inventory below lists tables that currently exist.

**Implementation note (2026-12-09):** The first curated marketplace uses independent `marketplace_categories`, `marketplace_products`, and `marketplace_product_versions` tables plus a per-user `marketplace_favorites` pivot. Product JSON snapshots do not point at workspace-owned `design_systems`. `marketplace_admin_activities` stores administrator actor/subject IDs where they still exist, an event key, and restricted metadata; it does not copy product JSON. Migration 000021 adds six platform feature flags (only two mutable) and platform-admin activity. Migration 000022 adds provider-independent billing plans, order/payment records, subscriptions, entitlements, and credit ledgers. It seeds one Free plan and backfills one active no-charge subscription for each existing workspace; it creates no historical orders or payments. Migration 000023 adds immutable version license snapshots, private package metadata, workspace license acceptances, and download-request history without backfill. Migration 000024 adds an empty append-only platform security-event table without a backfill. Migrations 000025/000026 add primitive/semantic token-layer metadata and backfill each existing semantic token as a primitive source while retaining the semantic value and adding a same-theme reference; reruns do not overwrite user values. Migration 000027 adds a nullable JSON field for sparse registered-component mobile token mappings without a data backfill. Packages live on the non-public `marketplace_packages` local disk; no ZIP is extracted. Manual payment records require platform-admin review. See ADR-0015/0016/0019/0020/0021/0022/0024/0025 and the Phase 6/7/10 reports.

**Current local schema:** Laragon MySQL 8.4.3, database `formiq`, 32 applied migrations and 43 tables. Migration 000022 added eight billing tables, one Free plan, and three active no-charge subscriptions for the three existing workspaces. Migration 000023 added four empty marketplace fulfillment tables. Migration 000024 added the empty `platform_security_events` table. Migrations 000025/000026 add the token layer and same-theme reference columns/index/foreign key, then backfill 132 primitive rows alongside 132 existing semantic rows. Migration 000027 adds nullable `design_system_components.mobile_configuration`; it does not backfill rows. Migration 000028 adds nullable `design_system_components.motion_configuration`; it does not backfill rows. The saved 480-1024px responsive breakpoint uses the existing `design_systems.settings` JSON and adds no schema change. The 264 design-system token rows have zero invalid references; existing themes, systems, components, and versions were retained. There are currently no billing orders, manual payments, direct entitlements, credit accounts, credit transactions, licenses, package metadata, acceptances, download requests, or security events. Rollback-isolated MySQL smokes exercised Studio create/save/relink/duplicate/mobile package-alias actions; those temporary records were rolled back. This is local development state only; production schema remains unverified.

## Implemented billing tables

Migration `2026_12_09_000022_create_billing_foundation_tables.php` adds:

- `billing_plans` and `billing_plan_entitlements` for keyed, configurable features and limits. Only the zero-price Free plan is seeded.
- `workspace_subscriptions` with immutable plan snapshots. Existing and newly created workspaces start on the Free plan without an order or payment.
- `billing_orders` with integer minor-unit amounts, currency, snapshots, and unique idempotency keys; `manual_payment_records` hold bounded offline references and administrator review status.
- `workspace_entitlements` for direct grants; `workspace_credit_accounts` and `workspace_credit_transactions` for a lockable balance and append-only ledger.

Workspace deletion nulls workspace references while preserving historical billing rows. No gateway, scheduled charge, invoice/tax calculation, or public production write is part of this schema.

## Marketplace fulfillment tables

Migration `2026_12_09_000023_create_marketplace_fulfillment_tables.php` adds:

- `marketplace_product_licenses`: one immutable identifier, name, version label, full terms, and SHA-256 per product version.
- `marketplace_product_packages`: one private-disk path, byte size, checksum, and uploader per version. The storage path is server-generated and rooted under `storage/app/private/marketplace-packages`.
- `marketplace_license_acceptances`: an order/workspace/user/version/license reference and accepted terms hash. The billing order also snapshots the agreed terms and package checksum.
- `marketplace_downloads`: each authorized download request with order, workspace, user, version, license, package, checksum, and request time. It records a request, not proof that the browser completed a transfer.

No license, package, acceptance, or download row is backfilled for existing catalog versions or orders because legal terms and package bytes cannot be inferred. Product deletion is restricted while fulfillment history depends on it.

## Platform security events

Migration `2026_12_09_000024_create_platform_security_events_table.php` adds `platform_security_events` with a unique event UUID, nullable actor/workspace references, event and outcome, optional subject identifiers, bounded JSON metadata, and indexes for event/time, actor/time, and workspace/time queries. The model blocks Eloquent updates and deletes; there is no admin mutation endpoint. This is an application-level append-only log, not database-enforced immutability or tamper-proof forensic storage. It records selected successful administrative membership, feature flag, marketplace/package, and billing operations. It does not include denied attempts, IP addresses, user agents, credentials, payment references, or raw user submissions. The table has no backfill.

## Design Studio primitive and semantic token layers

Migrations `2026_12_09_000025_add_design_system_token_layers.php` and `2026_12_09_000026_backfill_design_system_primitive_tokens.php` add a `layer` discriminator and nullable `reference_token_key` on the existing theme-token table. A composite foreign key and index keep references within the same theme. The backfill clones each legacy semantic token into a `primitive` row and points its semantic row at that source; it does not overwrite semantic values or historical snapshots. Backfill is idempotent and preserves edited rows.

Semantic values are materialized when a primitive source is saved so existing consumers of saved token values continue to work. References must resolve to a primitive in the same theme with matching token category and value type. Components continue to reference semantic tokens. Imports can carry validated optional reference metadata; legacy imports remain supported. Package JSON records mappings and CSS emits semantic aliases. Both down migrations intentionally preserve rows and columns for rollback safety. Production schema changes are not authorized.

## Design Studio mobile component mappings

Migration `2026_12_09_000027_add_mobile_component_token_mappings.php` adds nullable JSON `mobile_configuration` to existing component rows, with no backfill. The allow-listed Button/Input/Card registry defines the fields; each saved mapping must target a semantic token with that field's category in every theme. Blank mappings inherit the base component mapping. Migration 000028 adds nullable JSON `motion_configuration` with no backfill; supported effects and duration tokens are allow-listed. The saved mobile breakpoint is an integer from 480px through 1024px (768px legacy default), stored in `design_systems.settings` and used by preview and package CSS. No custom CSS, selector, media query, or breakpoint string is accepted. Both JSON columns preserve old rows through null/default handling; avoid destructive rollback on retained data.

## Logical ERD

```mermaid
erDiagram
    USERS ||--o{ WORKSPACE_MEMBERS : joins
    WORKSPACES ||--o{ WORKSPACE_MEMBERS : contains
    WORKSPACES ||--o{ WORKSPACE_INVITES : invites
    WORKSPACES ||--o{ PROJECTS : owns
    PROJECTS ||--o{ PROJECT_PAGES : lists
    PROJECTS ||--o{ AUDITS : receives
    AUDITS ||--o{ AUDIT_PAGES : captures
    AUDIT_PAGES ||--o{ AUDIT_MEASUREMENTS : measures
    AUDITS ||--o{ AUDIT_ISSUES : records
    AUDIT_ISSUES ||--o| AUDIT_ISSUE_STATES : disposition
    AUDITS ||--o{ AUDIT_SCORES : scores
    AUDITS ||--o| DESIGN_PROFILES : derives
    AUDITS ||--o{ AUDIT_SCREENSHOTS : stores
    WORKSPACES ||--o{ DESIGN_SYSTEMS : owns
    DESIGN_SYSTEMS ||--o{ DESIGN_SYSTEM_VERSIONS : versions
    DESIGN_SYSTEM_VERSIONS ||--o{ DESIGN_TOKENS : defines
    DESIGN_SYSTEM_VERSIONS ||--o{ DESIGN_COMPONENTS : defines
    DESIGN_COMPONENTS ||--o{ COMPONENT_VARIANTS : has
    DESIGN_SYSTEM_VERSIONS ||--o{ DESIGN_SYSTEM_FILES : packages
    DESIGN_SYSTEMS ||--o| PRODUCTS : lists
    PRODUCTS ||--o{ PRODUCT_CATEGORIES : categorized
    DESIGN_SYSTEM_CATEGORIES ||--o{ PRODUCT_CATEGORIES : categorizes
    MARKETPLACE_CATEGORIES ||--o{ MARKETPLACE_PRODUCTS : organizes
    MARKETPLACE_PRODUCTS ||--o{ MARKETPLACE_PRODUCT_VERSIONS : snapshots
    USERS ||--o{ MARKETPLACE_FAVORITES : saves
    MARKETPLACE_PRODUCTS ||--o{ MARKETPLACE_FAVORITES : favorited
    WORKSPACES ||--o{ COMPLIANCE_RULES : configures
    COMPLIANCE_RULES ||--o{ COMPLIANCE_RESULTS : evaluates
    AUDITS ||--o{ COMPLIANCE_RESULTS : snapshots
    WORKSPACES ||--o{ COMPLIANCE_EXCEPTIONS : approves
    PROJECTS ||--o{ VISUAL_BASELINES : owns
    AUDITS ||--o| VISUAL_BASELINES : approved_from
    VISUAL_BASELINES ||--o{ VISUAL_COMPARISONS : compares
    AUDITS ||--o{ VISUAL_COMPARISONS : compared_to
    WORKSPACES ||--o{ AI_GENERATIONS : requests
    AI_GENERATIONS ||--o{ AI_GENERATION_ISSUES : cites
    AUDIT_ISSUES ||--o{ AI_GENERATION_ISSUES : evidence
    WORKSPACES ||--o{ PURCHASES : makes
    PURCHASES ||--o{ PURCHASE_ITEMS : contains
    PRODUCTS ||--o{ PURCHASE_ITEMS : sells
    PURCHASES ||--o{ PAYMENTS : settles
    WORKSPACES ||--o{ SUBSCRIPTIONS : subscribes
    PLANS ||--o{ SUBSCRIPTIONS : prices
    SUBSCRIPTIONS ||--o{ PAYMENTS : settles
    PLANS ||--o{ PLAN_ENTITLEMENTS : grants
    WORKSPACES ||--o{ WORKSPACE_ENTITLEMENTS : overrides
    WORKSPACES ||--o{ CREDIT_TRANSACTIONS : meters
    WORKSPACES ||--o{ USAGE_EVENTS : consumes
    AUDITS ||--o{ REPORTS : reports
    REPORTS ||--o{ REPORT_SHARE_LINKS : shares
    WORKSPACES ||--o{ API_INTEGRATIONS : configures
    WORKSPACES ||--o{ ACTIVITY_LOGS : records
```

## Domain tables

### Identity and tenancy

- users: Laravel identity, verification, locale, and account lifecycle fields.
- workspaces: display name, slug, timezone, base currency, and lifecycle state.
- workspace_members: unique workspace_id + user_id, role, invitation/acceptance timestamps.
- workspace_invites: workspace, normalized email, role, token hash, expiry, and accepted/revoked timestamps.
- workspace_billing_profiles: legal/business name, address, country, invoice contact, and optional Moroccan ICE/IF fields.

### Projects and immutable audits

- projects and project_pages: workspace ownership, canonical host, configured pages, crawl settings, and project defaults.
- audits: project/workspace, requested URL and options snapshot, status, deterministic rule-set version, requester, idempotency key, timestamps, and failure code.
- audit_pages: requested/final URL, viewport, capture status, response metadata, and evidence references.
- audit_measurements: page, category, property, observed JSON value, selector/fingerprint, confidence, and measurement source.
- audit_issues: immutable issue identifier, category/severity, affected page, selector, actual/expected values, explanation, correction, confidence, and evidence references.
- audit_issue_states: mutable workspace disposition for an immutable issue (open, in_progress, resolved, accepted_exception, false_positive), actor, note, and timestamp. Preserve change history through activity_logs.
- audit_scores: one row per audit and scoring category, score, rule-set version, checks passed/failed/unavailable, and calculation metadata.
- design_profiles: one profile per audit, with normalized palette, typography/spacing signatures, radii, shadows, layout, theme, density, and consistency summary.
- audit_screenshots: private object key, audit/page, viewport, MIME, dimensions, digest, and byte count; never store screenshot bytes in MySQL.

### Design systems and marketplace

- design_systems: workspace-owned or platform-owned identity, name, status, owner, and source attribution.
- design_system_versions: immutable version snapshot, draft/review/published/archived lifecycle, version string, changelog, and publish timestamps.
- design_tokens: version, namespace, semantic path, type, value JSON, and optional description.
- design_components and component_variants: versioned component anatomy, props, state, token references, examples, and documentation.
- design_system_files: version, logical package path, MIME, digest, and private storage key.
- design_system_categories and product_categories: curated category taxonomy and product mapping.
- marketplace_categories and marketplace_products: active curated catalog categories plus standalone, published product metadata, access level, price placeholder, current version, schema-versioned design snapshot, and documentation. Product snapshots are separate from tenant design systems.
- marketplace_product_versions: immutable published product snapshots/documentation, unique by product and version.
- marketplace_favorites: unique user/product association for a signed-in user's private saved list; it is not a purchase or entitlement.
- marketplace_admin_activities: product/category administration events with nullable foreign keys (`nullOnDelete`) and bounded metadata; admin workflows do not edit or delete events, and deleting an administrator or catalog record preserves the historical event.
- platform_feature_flags: one row per application-known global feature key, a boolean state, and nullable updater. Migration 000021 seeds two mutable local features on and four live integrations off; the application refuses to enable any configured non-mutable flag even if its row changes.
- platform_admin_activities: nullable administrator, event, subject, timestamps, and bounded JSON metadata for platform flag changes. This supports product operations history and is not tamper-proof security audit storage.
- workspace_activities: workspace-scoped actor, event, subject type/id, and timestamp. Admin membership role/removal actions append an event here; the current table does not retain before/after role values.
- products: one marketplace offer per listed design_system; pricing mode, amount/currency, license, visibility, and active version.
- purchases and purchase_items: buyer workspace/user, status, price/license snapshots, purchased product version, and idempotent order reference.
- design_system_downloads: authorization/audit trail for every package delivery.

### Compliance, monitoring, and AI

- compliance_rules: workspace/project or design-system-version scope, rule config, numeric tolerance, severity weight, and version.
- compliance_exceptions: approved project/rule/selector exception, reason, approver, expiry, and status.
- compliance_results: immutable rule result attached to an audit, with actual/expected evidence, severity, and rule version.
- Implemented local tables (migrations 000019-000020): `compliance_rule_sets` stores workspace/design-system-scoped immutable profile versions with JSON definitions and unique version keys; `compliance_comparisons` stores workspace/system/profile references, source/result hashes, immutable JSON result snapshots, source type, user, and generated timestamp. These are local fixture/import comparisons; they are not attached to scanner audits.
- monitoring_schedules, visual_baselines, visual_comparisons: schedule configuration; approved audit baseline; immutable baseline/current audit pair, viewport, difference summary, and screenshot references.
- ai_generations: workspace, requester, mode, provider/model snapshot, prompt/schema version, status, evidence digest, output JSON, and idempotency key.
- ai_generation_issues: normalized pivot from a generation to each cited audit issue.
- ai_usage: provider, model, input/output/cached token counts, retry count, cost snapshot, and provider request ID.

### Billing, usage, reports, and operations

- plans and plan_entitlements: versioned plan definition and named resource limits/features.
- subscriptions and payments: workspace subscription lifecycle, provider reference, payment status, verified amount/currency, and webhook idempotency.
- workspace_entitlements: explicit grants/overrides with source and expiry; replaces proposed user_entitlements because paid access is workspace-scoped.
- credit_transactions: append-only credit ledger with positive/negative delta, reason, related audit/purchase, and unique idempotency key. Apply balance changes and reservation changes in a transaction.
- usage_events: metered audit/page/browser-second/AI-token/storage/download usage with workspace, resource, quantity, provider, and idempotency key.
- reports and report_share_links: report snapshot, brand settings, hashed opaque token, scope, expiry, revocation, and last access metadata.
- api_integrations: workspace/provider configuration; credentials encrypted at application level and masked on read.
- activity_logs: workspace/actor/action/subject/timestamp and bounded safe metadata.
- settings: only administrator-managed runtime settings that genuinely need database editing; use config files for static settings.

Laravel infrastructure tables are framework-owned: migrations, sessions, password reset tokens, notifications, cache/locks, jobs, failed_jobs, and job_batches only when batching is used. There is no FORMIQ jobs domain table.

## Important constraints

- Carry workspace_id on high-volume tenant tables for straightforward scoped queries and indexes. Use composite indexes such as (workspace_id, created_at), (project_id, created_at), (audit_id, category), and (audit_id, page_id).
- Foreign-key all internal references; use unique constraints for membership, version numbers, payment provider IDs, idempotency keys, product slugs, and category slugs.
- Keep audit measurements, scores, Design DNA, and compliance results append-only after completion. Mutable review annotations are separate.
- Store amounts as integer minor units with ISO currency and price/license snapshots. Never recalculate an old purchase from today's product price.
- Use JSON for bounded and schema-versioned values such as token values, measurement values, provider metadata, and entitlement configuration; do not put queryable identities or authorization decisions only in JSON.
- Use soft deletion only where restoration is needed. Account deletion must schedule deletion/anonymization of dependent personal data while preserving records that must be retained for accounting.
- Store screenshots, exports, and downloadable packages in private Laravel Storage disks. MySQL stores keys and metadata only.
- Avoid storing full page HTML. Retain the smallest evidence needed to explain findings and comply with the published retention policy.
- Use utf8mb4 for Arabic and French content. Store timestamps in UTC and localize for display.
