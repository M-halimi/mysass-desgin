# ADR-0004: User authorization for independent SaaS modules

- Status: APPROVED by explicit user instruction
- Date: 2026-12-08
- Scope: selected independent slices across the existing Phase 2-8, 10, and 12 roadmap

## Context and authorization

The user supplied a written implementation brief authorizing continued implementation of the independent FORMIQ product modules listed below, with no repeated approval between tasks. The original Phase 0-12 order, names, and outcomes remain intact. This ADR records authorization; task completion and verification remain tracked separately in `TASKS.md`, `PROJECT_STATUS.md`, and phase reports.

Approved scope:

- Complete remaining Phase 2 foundation, public-site, localization, and user-preference work.
- Implement Phase 3 authentication/account lifecycle, workspaces, memberships, roles, policies, and workspace isolation.
- Implement Phase 4 project/page URL registration and project lifecycle only; do not create scans or browser jobs.
- Implement Phase 5 reports backed only by actual stored FORMIQ data.
- Implement Phase 6 first-party Component Lab, Design System Studio, versioned tokens/components/themes, and deterministic AI-ready exports.
- Implement Phase 7 curated first-party catalog, admin publishing/CRUD, and the explicitly requested AXIS, PURE, and NASS demonstration systems.
- Implement Phase 8 local token/fixture compliance comparisons with immutable results.
- Implement Phase 10 provider-independent plans, purchases/subscriptions/manual verification, entitlements, and credit ledger foundations.
- Implement Phase 12 verification and Hostinger deployment preparation, without production deployment.

Explicit exclusions:

- Phase 1 live browser/provider work remains blocked until the independently enforceable egress and SSRF evidence gates pass.
- Phase 4 audit creation, capture jobs, external site visits, and live measurements are not authorized.
- Phase 9 AI-provider calls and Phase 11 live visual monitoring are not included.
- Uiverse catalog ingestion remains separately gated; first-party Button Lab examples are authorized.
- No live payment provider, charge, paid API, production database change, production deploy, remote push, React/Vue/Inertia runtime, or persistent Node service is authorized.

## Alternatives considered

1. Continue the Phase 2 preview only: rejected because the user explicitly requested functional database-backed product modules.
2. Start live scanning before the security gate: rejected because it violates the existing Phase 1 release boundary and the user's explicit restriction.
3. Implement an independent modular monolith in roadmap dependency order: selected; it uses the approved Laravel/MySQL/Livewire architecture and preserves the phase outcomes.
4. Add all modules to one unbounded UI scaffold: rejected because each domain needs persisted data, validation, policies, and evidence specific to its own boundary.

## Security, accessibility, and performance consequences

- Workspace ownership must be enforced with scoped queries and Policies; client-supplied workspace IDs are not authorization.
- Product previews and imported/user content remain escaped and isolated. No scripts from catalog or customer content execute.
- Premium package/report downloads require server-side authorization; tokens and private files remain protected.
- Audit/report/compliance results must identify actual data sources. Local fixtures cannot be described as live website audits.
- Admin mutations and credit/entitlement changes require authorization, transactions, idempotency, and bounded activity metadata.
- Interfaces must keep keyboard access, reduced motion, RTL, and responsive behavior from the existing design system.

## Costs, dependencies, and affected modules

- No paid provider or service is required for the approved deterministic and local modules. A live payment provider remains unapproved.
- Dependencies follow the existing architecture: identity/workspaces precede projects and tenant data; design systems precede exports/catalog items; billing entitlements precede premium downloads; compliance and reports consume only persisted inputs.
- Affected modules include authentication, workspaces/projects, design tokens/components, exports, curated marketplace/admin, billing foundations, local compliance, reports, tests, and deployment documentation.
- MySQL is the target database. The initial local connection attempt returned SQLSTATE 1045; on 2026-12-08 this was resolved by setting a new local-only app password, creating the intended `formiq` schema, and applying approved additive migrations. The 11-migration count records the schema at that point; the current local schema has 19 applied migrations after the Phase 5 report table and Phase 6 typography data backfills. Production DB configuration remains unverified. See the current handovers for evidence and data boundaries.

## Migration, replacement, and rollback

- Use additive, reversible migrations with foreign keys, unique constraints, and indexes. Preserve existing user data; never use `migrate:fresh` or `db:wipe` on MySQL.
- Keep provider boundaries absent or stubbed for the excluded live features. Deterministic modules can run without AI/browser/payment credentials.
- Roll back an individual module by reverting its application changes and its migrations only after verifying no user data depends on the new schema. Retain backups and user data; do not destructively roll back a populated production database.

## Approval

The user's attached instruction dated 2026-12-08 explicitly says they authorize continued implementation of the listed independent modules, requires testing/authorization validation, and preserves the scanner security restriction and live-payment restriction. This is the recorded approval. Each task must still reach VERIFIED only with its own evidence.

## 2026-12-08 implementation follow-up

The Phase 3 identity/workspace and Phase 4 project-registration tasks were implemented with additive migrations and verified against local MySQL and the application test suite. URL registration stores canonicalized URL references only; it does not resolve DNS, fetch remote content, or close the Phase 1 SSRF gate. No production database was touched. Phase 6 tasks 6.1-6.4 remain the next authorized dependency; task 6.5 is separately documented in ADR-0005.

### Local email-verification workflow

The workstation log mailer does not send email to an inbox. To keep normal verification enabled while making local registration usable, the verification notice renders a temporary signed link for the currently authenticated user's own account only when `APP_ENV=local`. The built-in authenticated/signed verification route still processes the request; production UI and delivery behavior are unchanged. This follow-up is pending browser review and adds no schema, dependency, or external email service.

### MySQL identifier lengths in Phase 6 migrations

The local MySQL migration run exposed Laravel-generated index and foreign-key names longer than MySQL's 64-character identifier limit. Short explicit identifiers are now used for the affected indexes and constraint; the tokens migration also resumes a partially created table by adding only missing indexes and the foreign key, without dropping the table or its rows. The local migration run and resulting schema are verified in `TESTING.md` and the Phase 6 schema handover.

### Phase 5 saved-design-system reports

Tasks 5.1-5.2 are VERIFIED for immutable reports of saved design-system data, workspace-scoped history, and authorized JSON/HTML downloads. The additive reports migration is applied to local MySQL only. Reports state that website scanning, compliance assessment, and accessibility certification were not performed. See ADR-0008, the Phase 5 report, and the Phase 5 handover.

### Phase 7 curated marketplace catalog

Task 7.1 is VERIFIED for the authenticated, first-party catalog, versioned AXIS/PURE/NASS demonstration snapshots, category/search/filter/sort controls, structured previews, and product history. Favorites and local preview portions of 7.2 are implemented; license and entitlement fulfillment/download history remain pending Phase 10. Phase 7 migrations 000016/000017 are applied to local MySQL only; all 21 migrations now report `Ran` across 25 tables. See ADR-0015 and the Phase 7 report. No production data, purchase, license grant, or download record was created.
