# ADR-0017: Deterministic local compliance comparisons

- Status: APPROVED under the user's 2026-12-08 independent-module authorization
- Date: 2026-12-08
- Scope: Phase 8 tasks 8.1-8.2, imported tokens and local measurement fixtures only

## Context

FORMIQ needs useful compliance comparisons while the Phase 1 browser/e-gress security gate remains blocked. The authorized source data is saved FORMIQ design-system data, a user-pasted token export, or a user-supplied local fixture. No request may visit a project URL or run browser capture as part of this feature.

## Decision

- Compare supported color, typography, spacing, radius, and component-configuration values deterministically in application code.
- Store workspace-scoped, immutable rule-set versions and immutable result snapshots, including source/result hashes and explicit `website_scan`, `browser_capture`, and `accessibility_certification` status fields.
- Accept pasted JSON only after bounded schema and value validation. Do not fetch URLs, execute input, or load external resources.
- Keep an empty supported-check set unscored. Compare colors with a documented normalized RGBA distance and dimension values with profile tolerances; neither calculation is a WCAG score or visual certification.
- Allow root-font-size normalization for `rem` values and preserve issue severity in the selected immutable rule-set version.

## Alternatives considered

1. Wait for live scans: rejected because it would couple Phase 8 to the blocked Phase 1 SSRF/egress gate.
2. Label imported fixtures as website audits: rejected because no browser or page measurements were collected by FORMIQ.
3. Store only the latest mutable comparison: rejected because rule changes and later results must not rewrite prior evidence.
4. Use a third-party color/compliance provider: rejected because deterministic local calculation is sufficient and avoids paid services and new data processors.

## Security, performance, and dependencies

- Inputs are validated and size-bounded before comparison; arbitrary schemas and unknown actual keys cannot trigger code execution.
- All profile, comparison, history, and download queries are scoped to the authenticated workspace and authorized design system.
- Foreign keys preserve the workspace/system/profile relationship. Profile versions and result snapshots are immutable at the application-model boundary.
- Comparison work is local and bounded by token/component limits. This adds no queue, provider, paid API, or external request.
- Dependencies: Phase 3 workspace policies, Phase 6 saved design systems, and Phase 5 data-backed reporting conventions. A future live scan can provide imported measurement data only after the separate Phase 1 security gate passes.

## Database impact and rollback

Migrations 000019 and 000020 add `compliance_rule_sets` and `compliance_comparisons` with workspace-scoped foreign keys, version uniqueness, indexes, and JSON snapshots. They were applied to the confirmed local MySQL 8.4.3 `formiq` database. The DML smoke created profile/result rows inside a transaction and rolled them back; both tables remain empty. No production database was accessed.

Rollback requires reviewing profile/comparison data first. Preserve user evidence; do not drop populated tables automatically. Code can be reverted separately from the additive migrations.

## Verification and limitations

Focused engine/feature tests cover supported categories, tolerances, root-font normalization, severity, profile versions, immutability, workspace authorization, fixture/import labeling, private JSON output, RTL, and theme attributes. The MySQL rollback-isolated insert smoke passed. Responsive browser review is pending. This feature is not a live audit, WCAG assessment, accessibility certification, or scanner implementation.

The recorded user authorization covers this local module. It does not authorize live browser access, AI, paid services, production schema changes, or deployment.
