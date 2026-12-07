# FORMIQ database proposal

**Target:** MySQL with utf8mb4, Eloquent, foreign keys, and workspace-scoped records. This is a logical design, not migrations.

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
- products: one marketplace offer per listed design_system; pricing mode, amount/currency, license, visibility, and active version.
- purchases and purchase_items: buyer workspace/user, status, price/license snapshots, purchased product version, and idempotent order reference.
- design_system_downloads: authorization/audit trail for every package delivery.

### Compliance, monitoring, and AI

- compliance_rules: workspace/project or design-system-version scope, rule config, numeric tolerance, severity weight, and version.
- compliance_exceptions: approved project/rule/selector exception, reason, approver, expiry, and status.
- compliance_results: immutable rule result attached to an audit, with actual/expected evidence, severity, and rule version.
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
