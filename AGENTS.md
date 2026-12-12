# FORMIQ engineering instructions

## Product and approved scope

- FORMIQ is a design intelligence, design system, compliance, and AI design engineering SaaS. It is not a website builder or a multi-vendor marketplace.
- Preserve the original Phase 0-12 roadmap and numbering. Do not reorder, remove, or replace its outcomes.
- Treat ROADMAP.md and TASKS.md as the work boundary. The user explicitly authorized the additional independent modules recorded in ADR-0004 on 2026-12-08: remaining Phase 2 foundation/localization; Phase 3 identity and workspaces; Phase 4 project registration only (no audits/scans); Phase 5 data-backed reports; Phase 6 Component Lab, Design System Studio, and deterministic exports; Phase 7 curated marketplace and admin; Phase 8 local compliance; Phase 10 provider-independent billing foundation; and Phase 12 verification/deployment preparation. This authorization does not approve live scanning/provider work, Phase 9 AI-provider calls, Phase 11 live monitoring, paid services, live payment processing, production database changes, or production deployment.
- Keep Phase 1 tasks 1.3-1.8 blocked until the independent egress/security requirements are met. On 2026-12-08, the user separately authorized a public, read-only snapshot of the complete Uiverse Buttons catalog as Phase 6 task 6.5. This does not authorize request-time scraping, automatic/live catalog sync, other Uiverse categories, or production deployment.
- Before each approved phase, inspect the current repository, state the implementation plan, risks, and affected files. After it, report completed and incomplete work.
- Never claim an API, scan, audit, payment, screenshot, measurement, export, or integration is operational unless it has been implemented and verified.
- At each session start, read AGENTS.md and PROJECT_STATUS.md, inspect Git status/branch, current tasks, and relevant ADRs. At session end, update status and write a handover.

## Stack

- Laravel 13, PHP constraint beginning at 8.4 where the production host supports it, Livewire 4, Blade, Alpine supplied by Livewire, Tailwind CSS 4, Vite, and MySQL.
- Use the first-party Laravel Livewire starter kit as the authentication base unless Phase 2 review identifies a concrete incompatibility. Customize its presentation to match DESIGN.md.
- Use Laravel Eloquent, Policies, Gates, Notifications, Scheduler, and the database queue. Keep browser automation and AI behind provider adapters.
- Alpine is already bundled with Livewire. Do not install or initialize it twice. If manual bundling is later required, follow Livewire's current bundling instructions.
- Do not introduce React, Vue, Inertia, a persistent Node server, mandatory Redis, self-hosted browser automation, or a production VPS requirement.
- Node is for local dependency tooling and compiled assets only.

## Implementation standards

- Use conventional Laravel structure with small domain folders for justified business boundaries. Prefer simple actions, DTOs, enums, policies, jobs, and contracts where they clarify a real boundary.
- Scope workspace data through the authenticated workspace and enforce access with Policies. A global scope alone is not an authorization boundary.
- Keep audit evidence immutable. Store user dispositions separately from measured findings.
- Treat scanned page content as untrusted input. Never execute user-provided scripts.
- Keep premium package files and screenshots private; authorize each download or share-link request.
- Use centralized semantic design tokens, accessible keyboard behavior, complete RTL support, and reduced-motion behavior.
- Use migrations with foreign keys, unique constraints, and indexes. Keep raw provider payloads and user-authored content out of broadly readable logs.
- Re-fetch current official documentation before using or stating version-sensitive package APIs or configuration. Pin resolved dependencies in lock files.
- Update README.md and the relevant architecture, security, deployment, and change-log documents as decisions change.

## Verification

For an approved implementation phase, follow the user's engineering brief: run the relevant Pest/PHPUnit checks, PHP lint, Pint, route and authorization checks, responsive review, and production asset build. Report exact commands and outcomes. Do not describe an unrun check as passed.

## Governance

- Keep PROJECT_STATUS.md, TASKS.md, ROADMAP.md, TESTING.md, KNOWN_ISSUES.md, CHANGELOG.md, and phase reports current without duplicating technical source documents.
- Use the status values NOT_STARTED, IN_PROGRESS, BLOCKED, FAILED, VERIFIED, and APPROVED. Mark VERIFIED only with recorded evidence.
- Record important technical choices in docs/decisions/ ADRs, including alternatives, security/performance, costs, dependencies, affected modules, migration/replacement, rollback, and approval status.
- Do not activate paid services or push commits remotely without explicit approval. Document a rollback for every significant change.
- Explain progress and technical decisions to the user in Moroccan Darija. Keep source code and project documentation in English.
- For requested modifications, report affected phase/task, files/modules, necessity, database impact, breakage risks, security/performance consequences, effort, regression checks, and rollback before major changes.
