# ADR-0031: Include saved local compliance results in reports

- Status: APPROVED within the user's existing Phase 5/8 authorization
- Date: 2026-12-11
- Scope: Phase 5 saved-report extension using existing Phase 8 immutable results
- Related: ADR-0004, ADR-0008, ADR-0017

## Context

Phase 5 reports contained saved design-system snapshots, while Phase 8 stored separate immutable local token/fixture comparison results. Both inputs are authorized and persisted, so a newly generated report can include a concise record of relevant comparisons without re-running an assessment or contacting a website.

## Decision

- Generate schema-version-2 reports. Keep existing schema-version-1 snapshots readable and immutable.
- Query comparisons through the locked source design system and its workspace, newest first. Include at most 10 records and store total, included, and omitted counts.
- For each result, include its ID, date, validated source type, profile name/version/theme, baseline and actual SHA-256 hashes, summary, no-scan scope, and at most the first 50 findings.
- Project findings to key/category/issue/severity/distance/tolerance. Do not copy raw expected or actual values, imported token payloads, local fixture payloads, full baselines, or rule definitions into the new report.
- Store omitted-finding counts. Escape every displayed field. Localize the report section and scope notice in English, French, and Arabic.
- Report that saved local comparisons were included when any exist. Continue to state that no website scan, browser capture, live audit, or accessibility certification occurred.
- Do not create or update compliance records during report generation. The report is an immutable snapshot of previously persisted results.

## Alternatives

- Linking to comparison IDs only would require later reads and would make the report change or break when source records become unavailable.
- Copying full comparison snapshots would duplicate raw imported/local inputs and increase report size without being necessary to summarize evidence.
- Re-running the comparison during report generation would create a new assessment and violate the saved-result boundary.
- Fetching a project URL or labeling a fixture as a website audit is excluded by ADR-0004 and the Phase 1 SSRF/egress gate.

## Security, performance, and cost

The comparison query is scoped by both the design-system relationship and matching workspace ID. It runs while the source system is locked, consistent with Phase 8 comparison writes. The result count is recorded separately from the 10 included entries; each included result is limited to 50 sanitized finding summaries. Raw imported/fixture values are omitted. All view content is escaped and every download retains private/no-store headers and existing workspace authorization. No queue, provider, external request, paid service, or dependency is used.

## Data, migration, and rollback

The existing `design_system_reports.snapshot` JSON column stores schema version 2; no migration or new column is required. Schema version 1 report rows are unchanged and remain renderable/downloadable. The report-level design-system source hash remains specifically a hash of the canonical saved design-system snapshot; each comparison includes its own baseline and actual hashes. Revert the report action, views, translations, tests, ADR, and handover together. Preserve all existing compliance and report rows; do not roll back or drop populated tables.

## Verification and boundaries

Tests cover empty and populated results, issue summaries without raw values, caps/omitted counts, schema-version-1 compatibility, English/French/Arabic standalone HTML, same-system/workspace isolation, existing report authorization, escaping, and private download headers. The full Pest suite passed 163 tests / 1,318 assertions; the report suite passed 10 / 125; report+compliance tests passed 20 / 211. Scoped PHPStan had 0 errors; Pint, PHP syntax (392 non-vendor files), Blade cache/clear, four report routes, Vite build, and `git diff --check` passed.

A rollback-only local MySQL 8.4.3 smoke generated a Phase 8 comparison and Phase 5 report in one transaction, verified the v2 summary/no-raw-value behavior, rolled back, and confirmed row counts were unchanged. Read-only status showed 43 tables and 32 applied migrations. No migration, production database, browser scan, live payment, or deployment was used. Browser review of report pages remains pending.
