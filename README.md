# FORMIQ

**Build with AI. Design with intelligence.**

FORMIQ is planned as a design intelligence SaaS for inspecting public websites, producing evidence-backed design audits and Design DNA profiles, editing and exporting design systems, and selling curated original systems.

## Project status

Phase 0 is recorded in Git at baseline commit `50a8a58` (`phase-0-baseline`). The active branch is `phase/1-browser-provider-poc`. The first Phase 2 foundation slice is VERIFIED; the additional independent modules authorized in ADR-0004 are being implemented by task.

Phase 1 tasks 1.1 and 1.2 are verified. Tasks 1.3-1.8 remain BLOCKED: local tests use fixtures only, and no live provider adapter, capture, or effective SSRF control exists. Phase 2 does not change this boundary.

The implemented application contains the Laravel 13 / Livewire 4 base, CSS-first design tokens, verified authentication, workspace policies, localized settings, project/page URL registration, the Design Studio, saved-data reports, local compliance comparisons, a curated marketplace, an Admin Control Center, and a provider-independent billing foundation. The latest read-only local MySQL check on 2026-12-12 reports all 32 migrations `Ran` and 43 tables; production schema and deployment are unverified. The Studio includes per-component motion presets and a saved 480-1024px mobile breakpoint (768px default) used by its preview and deterministic CSS exports. The public `/buttons` page serves a pinned, read-only snapshot of 1,231 Uiverse button examples. The authenticated `/marketplace` contains original AXIS, PURE, and NASS demonstrations, versioned previews, search, filters, and private favorites. Marketplace admins can publish versioned licenses and upload private ZIP packages; eligible products can be ordered by workspace and downloaded after license acceptance and entitlement checks. Premium orders still use offline payment review; online checkout and recurring charges are unavailable. `/admin/security-events` lists selected successful privileged actions in an application-level append-only log; it is not a forensic or tamper-proof audit system.

## Run locally

Requirements: PHP 8.4+, Composer, and Node.js 24+ with npm. Database-backed authentication can use MySQL or SQLite for local development. The local component reference can be opened without product data.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
# Configure a local database in .env before using database-backed routes.
npm ci
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000/__internal/app-preview` or `http://127.0.0.1:8000/__internal/components` while `APP_ENV=local`. These internal routes are registered only in local and testing environments. `npm run dev` starts the local Vite development server when hot reload is needed; Node is not a production runtime requirement.

Open `http://127.0.0.1:8000/buttons` for the public button catalog. It uses the committed snapshot under `resources/data/uiverse-buttons/` and does not contact Uiverse during requests. See [the catalog implementation report](docs/phases/phase-6-uiverse-buttons.md), [ADR-0005](docs/decisions/ADR-0005-uiverse-button-catalog.md), and [third-party notices](docs/licenses/THIRD-PARTY-NOTICES.md). The page is available in the codebase; it has not been deployed to production.

After signing in with a verified account, open `/marketplace` to explore curated design systems and `/marketplace/downloads` for the current workspace's ready packages and request history. A marketplace product becomes downloadable only after an admin publishes exact license text, uploads its versioned ZIP package, and the workspace receives an entitlement; seeded demos remain preview-only. Premium orders require an offline payment record reviewed by a verified platform administrator. A verified platform administrator can use `/admin`, `/admin/marketplace`, and `/admin/billing` after `FORMIQ_ADMIN_EMAILS` is set locally; its default is empty and denies access. Workspace owners cannot be demoted or removed in admin membership tools. Online payment processing is not connected. See the [Phase 7 marketplace report](docs/phases/phase-7-marketplace.md), [Phase 10 billing report](docs/phases/phase-10-billing-foundation.md), and ADR-0015/0016/0018/0020/0021.

After signing in with a verified account, open `/studio` to manage workspace design systems. The Studio supports preset onboarding, token/component editing, autosave, immutable snapshots, validated token JSON import, a saved section builder with live preview, and deterministic ZIP export of saved data. One shared registry drives Button/Input/Card editing and package definitions; the Studio links to the pinned public Button Library. Packages include the full component registry and metadata for all 1,231 catalog entries with attribution and the MIT notice, but not the community snippets. Local design recommendations suggest previewable/applicable text colors when body or button contrast falls below 4.5:1; these checks are limited and are not an accessibility audit. The color workbench accepts HEX, RGB, HSL, and OKLCH values with opacity and generated shades; typography includes a licensed Noto/system font catalog, modular scale presets, mobile body/heading sizes, whitelisted weights, and stepped/fluid scaling. Legacy Noto family token values remain stored unchanged and map to the bundled variable-family names in CSS. The Studio preview supports 320-1440px; ZIP exports reference font family names but do not contain font binaries. Packages include CSS/Tailwind 4 themes, Blade examples, section JSON/CSS/escaped HTML, an offline preview, and integration guidance. Broader intelligence rules, additional export targets, and Studio browser review remain in progress. See the [Studio report](docs/phases/phase-6-design-studio.md), [ADR-0007](docs/decisions/ADR-0007-design-system-studio.md), and [ADR-0013/0014](docs/decisions/ADR-0013-shared-component-registry.md).

Open `/reports` after signing in with a verified account to view workspace-scoped reports of saved design-system data and download JSON or standalone HTML. These reports do not scan a website or assess compliance. See the [Phase 5 report](docs/phases/phase-5-reports.md) and [ADR-0008](docs/decisions/ADR-0008-phase-5-saved-design-system-reports.md).

Open `/compliance` to compare a saved design-system baseline with pasted tokens or a local fixture. Results are workspace-scoped and explicitly state that no website scan, browser capture, or accessibility certification was performed. See the [Phase 8 report](docs/phases/phase-8-compliance.md) and [ADR-0017](docs/decisions/ADR-0017-local-compliance-engine.md).

### Local registration

Registration and login are available at `/register` and `/login`. For a clean checkout, configure the intended MySQL server and credentials in the ignored `.env`, confirm the database and account grants, then apply additive migrations with `php artisan migrate`. Migrations 000022-000028 add billing, marketplace fulfillment/security-event, token-layer, and mobile component-mapping data/schema; review migration code and take a backup before running them on a retained database. They do not create marketplace licenses, packages, acceptances, downloads, orders, security events, or charges. Do not use `migrate:fresh` on a database that may contain data. This workstation's Laragon MySQL setup reports all 32 current migrations as applied to local `formiq`; credentials remain local-only and are not included in this repository. An optional SQLite test setup uses `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`.

Email verification is required to enter the authenticated dashboard. The local `MAIL_MAILER=log` setting writes verification messages to `storage/logs/laravel.log` instead of sending email; use the link in that log to verify a local account. Configure a real mail service only when one is available and approved. The local MySQL migration state is development evidence, not a production readiness claim.

## Phase 12 preparation

Local verification and a conditional Hostinger runbook are being prepared. The runbook is not approval to deploy or change production. Exact plan requirements, browser review, and production readiness remain open; see [Phase 12 report](docs/phases/phase-12-verification-deployment-preparation.md), [deployment assessment](DEPLOYMENT.md), and [Hostinger runbook](docs/runbooks/hostinger-deployment.md).

## Phase 0 documents

- [Architecture](ARCHITECTURE.md)
- [Database and ERD](DATABASE.md)
- [Design system specification](DESIGN.md)
- [Security threat model](SECURITY.md)
- [Deployment and infrastructure estimate](DEPLOYMENT.md)
- [Roadmap](ROADMAP.md)
- [Engineering instructions](AGENTS.md)
- [Decision log](CHANGELOG.md)
- [Current project status](PROJECT_STATUS.md)
- [Phase tasks](TASKS.md)
- [Testing plan](TESTING.md)
- [Known issues](KNOWN_ISSUES.md)

## Phase 1 documents

- [Browser provider comparison](docs/phases/phase-1-browser-provider-comparison.md)
- [Provider-independent browser security architecture](docs/phases/phase-1-security-architecture.md)
- [Browser scanning threat model](docs/phases/phase-1-threat-model.md)
- [Provider decision framework](docs/phases/phase-1-provider-decision-framework.md)
- [Phase 1 readiness report](docs/phases/phase-1-readiness-report.md)
- [Phase 1 blocked checkpoint](docs/phases/phase-1-checkpoint.md)

Tasks 1.1 and 1.2 are verified. Security architecture, threat model, provider decision criteria, and local-only policy fixtures are documented, but Tasks 1.3-1.8 remain blocked because no provider session or independently verified egress boundary is available. The fixture model is not operational SSRF protection. No paid service or external credential has been approved.

## Phase 2 foundation

The first approved slice is VERIFIED, including responsive LTR and dark-theme RTL browser checks. See the [Phase 2 report](docs/phases/phase-2-foundation.md), [decision record](docs/decisions/ADR-0003-laravel-design-system-foundation.md), [task tracker](TASKS.md), and [current status](PROJECT_STATUS.md). Responsive screenshots are in [docs/evidence/phase-2](docs/evidence/phase-2/).

The separately approved UI refinement is tracked as Phase 2 task 2.8 in [its report](docs/phases/phase-2-ui-refinement.md) and [ADR-0006](docs/decisions/ADR-0006-phase-2-ui-refinement.md). The report links the new responsive evidence and distinguishes its presentation work from product integrations.
