# FORMIQ implementation roadmap

The roadmap is the original approved 13-phase product roadmap (Phase 0 through Phase 12). Preserve its phase order and scope. Phase 1 is approved. Later phases require explicit approval. Each phase is a separate approval boundary.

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

## First implementation recommendation

Approve Phase 1 before building authentication, marketplace, or studio modules. A scanner that cannot safely render public pages with a repeatable, bounded, SSRF-resistant capture invalidates a large portion of the product plan. The proof of concept should remain isolated and contain no production data.

## Release principles

- Do not run a feature from ordinary HTTP request time if it can be a bounded queue job.
- Do not create fake live audits or dashboard numbers. Mark controlled samples as demonstrations.
- Preserve versioned audit findings and design system releases.
- Keep payment, browser, AI, and storage integrations behind provider boundaries.
- If a phase fails its exit condition, document the failure and adjust the plan before depending on it.

