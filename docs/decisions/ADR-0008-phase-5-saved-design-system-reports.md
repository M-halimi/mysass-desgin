# ADR-0008: Saved design-system reports

- Status: ACCEPTED under the implementation authorization in ADR-0004
- Date: 2026-12-08
- Scope: Phase 5 tasks 5.1-5.2, saved design-system snapshots and authorized document downloads

## Context

The FORMIQ workspace can now store design systems, themes, tokens, components, and published versions. Phase 1 browser scanning and Phase 8 compliance results are not yet available. Phase 5 may therefore produce only a report of real saved FORMIQ design-system data; it must not imply that a website was scanned or assessed.

## Decision

- Generate a schema-versioned, immutable JSON snapshot from the saved design-system records. Store it in a workspace-owned design_system_reports row with a source SHA-256, optional source-system and creator references, and generation time.
- Keep reports as historical snapshots. Later changes to the source design system do not rewrite an earlier report.
- Resolve list, detail, generation, and download requests through the authenticated current workspace and the relevant Laravel Policies. Generate only from a visible, non-archived design system.
- Offer authenticated JSON and standalone HTML downloads with private/no-store headers, restrictive content policies, and no public share token or public file path.
- Label the source and scope explicitly: saved design-system data only; website scan not performed; compliance assessment not performed; accessibility certification not provided.

## Alternatives considered

1. Wait for scanner and compliance findings: rejected because saved design-system data already supports a useful, truthful report and Phase 5 is authorized.
2. Calculate a report on every view/download: rejected because the output would change over time and would not provide report history.
3. Store a mutable “latest report” on the design system: rejected because updates would overwrite history and mix report lifecycle with source data.
4. Add PDF rendering or public share links now: rejected because neither is needed for the authorized output; public sharing would add token lifecycle, revocation, and rate-limit requirements.

## Security, accessibility, and performance consequences

- Workspace scoping and Policies protect report history and each export. The source hash identifies the canonical source snapshot; it is not a cryptographic signature or proof of tamper resistance.
- HTML output escapes saved values, blocks scripts and external resources, and is streamed with private/no-store, CSP, and nosniff. JSON downloads use the same authorization and private cache policy.
- The snapshot does not contain fetched website content, provider payloads, screenshots, or inferred compliance scores.
- Report generation reads a bounded saved design-system aggregate and writes one JSON row in a transaction while locking the source row. No performance benchmark or browser responsive review is claimed.
- English, French, and Arabic labels are provided; the standalone Arabic document sets RTL direction. A browser/assistive-technology review remains pending.

## Costs, dependencies, and affected modules

- No paid service, new dependency, external network call, AI call, or scanner is required.
- Dependencies: Phase 3 workspace authorization and Phase 6 design-system persistence. Compliance data can be added later only when Phase 8 provides real persisted results and its schema/version rules are defined.
- Affected modules: app/Actions/Reports, report model/controller/policy, workspace relation, route and navigation, localized report views, migration, feature tests, and Phase 5/status/security documentation.

## Database impact, migration, and rollback

- Migration 2026_12_08_000013_create_design_system_reports_table.php additively creates one table with workspace/source/creator foreign keys and short indexes. It does not alter existing tables or rows.
- The migration was previewed with php artisan migrate --pretend and applied to the developer's local MySQL formiq schema only. Production was not accessed.
- Application rollback: remove the report routes, UI, action/controller/policy/model relation, tests, and linked documentation as one module.
- Schema rollback: migrate:rollback for this migration drops the report table and all report history. Before any rollback where reports may exist, export/review retained report data and confirm a backup. Do not run rollback against production or populated data automatically.

## Approval

Phase 5 is authorized by the user's 2026-12-08 instruction recorded in ADR-0004. This ADR records the implementation boundary; task verification and incomplete checks remain in TASKS.md, TESTING.md, and the Phase 5 report.

## 2026-12-11 extension: saved local compliance summaries

After Phase 8 produced immutable local comparison records, Phase 5 was extended under the existing independent-module authorization. New reports use schema version 2 and may include the 10 newest saved comparison summaries belonging to the same design system and workspace, with up to 50 sanitized findings each. The report records omitted counts and comparison hashes, excludes raw imported/fixture values, and states that no website scan, browser capture, or accessibility certification occurred. Schema-version-1 reports remain readable. The existing JSON snapshot column requires no migration. See ADR-0031, the Phase 5 report, and the 2026-12-11 handover.
