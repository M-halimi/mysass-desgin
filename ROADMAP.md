# FORMIQ implementation roadmap

The roadmap is the original 13-phase product roadmap (Phase 0 through Phase 12). Preserve its phase order, numbering, and outcomes. User authorization recorded in ADR-0004 approves the independent modules listed there while retaining the unapproved scanner, AI-provider, live-monitoring, paid-service, and production-deployment gates.

| Phase | Outcome | Exit condition |
|---|---|---|
| 0. Repository and architecture | Inspect workspace, verify stack snapshot, produce architecture, ERD, design specification, threat model, hosting assessment, and roadmap. | Documents reviewed; scope and assumptions accepted. Complete as documentation. |
| 1. Browser provider feasibility | Minimal isolated proof of concept for one public page; compare provider capture fidelity, cost, timeout, and network controls. | SSRF tests pass for navigation, redirects, DNS rebinding, and subresources; repeatable captures return real evidence; provider/DPA/retention decision documented. See numbered tasks in TASKS.md. |
| 2. Laravel foundation and internal design system | Laravel 13 scaffold, deployment-safe config, Tailwind tokens, Blade component showcase, responsive app shell, locale/RTL foundation. | Locked dependencies, production asset build, shared component examples, no fake product metrics. |
| 3. Identity and workspaces | Authentication, email verification, workspace switcher, roles, invitations, policies, and tenant scoping. | Policy coverage for each role; cross-workspace access checks pass. |
| 4. Projects and audit pipeline | Projects/pages, quotas, queue lifecycle, provider adapter, private screenshots, deterministic initial measurements and issues. | A real public page can be scanned from a bounded job and produces immutable evidence and honest incomplete states. |
| 5. Design DNA and reports | Structured profiles, comparisons, audit results, issue disposition, evidence-led report output. | Each score is tied to a versioned rule and captured evidence; unavailable checks do not pass. |
| 6. Design System Studio and exports | Editable versioned tokens/components, local preview states, publish/duplicate/history, AI-ready package generation. | Validated package is downloadable only to entitled users; Tailwind 4 exports are CSS-first. |
| 7. Curated marketplace and admin publishing | Original products, categories, product details, licenses, private previews/packages, draft-review-published-archived workflow. | Product/version/package access is policy-checked and download events are recorded. |
| 8. Compliance engine | Compare audits with purchased, custom, imported, or approved baseline systems; versioned rules and exceptions. | Re-scans create immutable results; tolerances and exceptions are explicit. |
| 9. AI Fix Studio | Structured recommendations, provider adapter, evidence citations, usage accounting, prompt-injection boundaries. | Output schema validates; recommendations trace to real evidence and remain clearly unverified until users apply them. |
| 10. Billing, credits, reports, agency workflows | Entitlements, atomic credit ledger, manual payment verification, purchase/subscription lifecycle, branded reports and approvals. | Payment processing is idempotent; Moroccan provider eligibility is documented before any live gateway. |
| 11. Visual regression and monitoring | Approved baselines, scheduled scans, consistent viewport diffs, ignored regions, before/after view. | Stable comparisons, retention limits, bounded queue cost, and actionable false-positive controls. |
| 12. Security, optimization, deployment | Security review, quotas, retention/deletion, performance work, Hostinger deployment check, operational runbooks. | Actual host checks pass; queues, cron, private storage, backups, spend limits, and restore are exercised. |

## Phase 12 current status (2026-12-12)

Tasks 12.1-12.2 are IN_PROGRESS. Local automated checks and a conditional deployment runbook are recorded in `TESTING.md`, `docs/phases/phase-12-verification-deployment-preparation.md`, and `docs/runbooks/hostinger-deployment.md`. Browser/performance review and exact Hostinger plan, cron, private-storage, backup/restore, and production checks remain unverified. No production change or deployment occurred.

## First implementation recommendation

The Phase 1 browser security gate remains mandatory before browser-dependent scanning work. The separately approved Phase 2 foundation provides interface structure only and does not weaken or bypass that gate. Keep the proof of concept isolated and free of production data.

## Parallel development tracks and approval boundaries

The 2026-12-08 user authorization approves the independent slices in ADR-0004 across Phases 2-8, 10, and 12. Phase 4 approval is limited to project and page URL registration without scans. Phase 10 approval is limited to a provider-independent billing foundation and manual verification; live gateways remain unapproved. Phase 1 remains a security gate for scanning, and Phase 9 AI-provider, Phase 11 live visual monitoring, and production changes remain outside the authorization.

The Phase 1 browser security blocker gates browser-dependent work; it does not create evidence for or approval of other phases. The existing Phase 0-12 order and phase outcomes above remain unchanged. The table below records the approved scope and its dependency status without expanding it.

| Track | Existing roadmap scope | Browser dependency | Current disposition |
|---|---|---|---|
| Browser feasibility | Phase 1, tasks 1.3-1.8 | This is the gated work | BLOCKED until provider access and an independently verified egress boundary are available. Tasks 1.9-1.10 retain their existing dependency and status. |
| Product foundation and internal design system | Phase 2 | Independent of browser capture | Tasks 2.1-2.8 VERIFIED for their recorded scope. |
| Identity, workspaces, and project registration | Phases 3-4 | Independent of browser capture | Tasks 3.1-3.4 and 4.1-4.2 VERIFIED. Phase 4 implementation is limited to project/page URL registration; audit creation and scans remain BLOCKED by Phase 1. |
| Design system authoring and exports | Phase 6 | Independent of browser capture | Tasks 6.1-6.5 and DS-05/06/07/08/09 are VERIFIED for their recorded automated scope. DS-09 includes the saved-data ZIP and validated Button/Input/Card CSS, Tailwind CSS v4, and JSON snippets with registered variants. DS-03 undo/redo, primitive-to-semantic references, bounded mobile mappings, saved 480-1024px breakpoint, 320-1440px preview width, independent component states, and DS-04 licensed font behavior are covered by automated checks. Arbitrary CSS and user-defined breakpoints remain rejected. DS-01 and DS-10 browser/keyboard/accessibility/performance review remains open. See `docs/phases/phase-6-design-studio.md`. |
| Curated catalog and administration | Phase 7 | Independent of browser capture | Tasks 7.1-7.3 are VERIFIED for the approved local scope: curated previews, favorites, explicit versioned licenses, private packages, acceptance, Phase 10-backed fulfillment, protected workspace downloads, admin CRUD/publishing, membership permissions, platform controls, support metadata, and selected-success security-event history. Browser review remains pending; denied-attempt and tamper-proof forensic logging are not claimed. |
| Reports, local compliance, AI fixes, and visual monitoring | Phases 5, 8-9, and 11 | Reports/compliance depend on stored product inputs; AI and monitoring depend on later evidence/provider gates | Phase 5 tasks 5.1-5.2 are VERIFIED for immutable saved-data reports, including bounded summaries of prior Phase 8 comparisons with v1 compatibility. Phase 8 tasks 8.1-8.2 are VERIFIED for local imported-token/fixture comparisons, with browser review pending. Phase 9 provider calls and Phase 11 live monitoring remain outside authorization. |
| Billing foundation | Phase 10 | Independent of browser capture | Tasks 10.1-10.2 are VERIFIED for configurable plans, workspace orders/subscriptions, manual payment review, entitlements, idempotent credit ledger, workspace authorization, Free-plan assignment, localization, SQLite Pest, and rolled-back local MySQL smoke. Live payment gateways and charges remain outside authorization. |

Billing and admin surfaces show only stored, verifiable records. Payment references remain admin-only, and no revenue summary is shown without payment records; live payment processing remains outside the authorized scope.

The first Phase 2 implementation slice is approved and tracked in TASKS.md. Its original scope did not authorize scanner work, schema changes, commerce, AI integrations, or later-phase features. The expanded independent-module authorization is recorded separately in ADR-0004 and does not weaken the Phase 1 security boundary.

## Release principles

- Do not run a feature from ordinary HTTP request time if it can be a bounded queue job.
- Do not create fake live audits or dashboard numbers. Mark controlled samples as demonstrations.
- Preserve versioned audit findings and design system releases.
- Keep payment, browser, AI, and storage integrations behind provider boundaries.
- If a phase fails its exit condition, document the failure and adjust the plan before depending on it.
