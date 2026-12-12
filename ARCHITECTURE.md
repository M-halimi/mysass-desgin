# FORMIQ architecture

**Status:** product-level target architecture, reviewed 11 December 2026. Phase 2 tasks 2.1-2.8, Phases 3-5, and recorded slices of Phase 6 are verified locally. Phase 7 tasks 7.1-7.3 are verified for the approved local implementation scope: authenticated curated catalog, licensed fulfillment, admin marketplace operations, central membership/support controls, platform settings, and selected successful security events. Marketplace/category/product administration and central controls use the verified email allowlist; failed-job metadata is read-only. The security-event log is application-level and does not capture denied attempts or provide tamper-proof forensic storage. Phase 5 reports saved design-system snapshots only; Phase 8 local imported-token/fixture comparisons are implemented without scanning. Phase 6 now includes a licensed Noto/system font catalog and bounded responsive preview widths; full Studio browser review, broader rendering and additional exports remain in progress under ADR-0007. Live scanner/provider, AI-provider, payment, and production operations remain gated.

## Product boundary

FORMIQ connects the design engineering lifecycle:

**Discover -> Inspect -> Standardize -> Implement -> Validate -> Monitor**

The core value is evidence-based inspection of public, rendered pages; a measurable Design DNA profile; editable and versioned design systems; compliance checks; and AI implementation guidance grounded in real audit evidence. Marketplace inventory is first-party curated content. Multi-vendor publishing and authenticated-site scanning are outside the MVP.

## Stack decision snapshot

| Layer | Proposed baseline | Verification |
|---|---|---|
| Framework | Laravel 13; locked patch: 13.45.0 | The project constraint starts at PHP 8.4; verify production PHP support against the exact host plan. |
| Runtime | PHP 8.4 minimum project constraint; use PHP 8.5 where the host supports it | PHP 8.4 is entering security-only support at the end of 2026; PHP 8.5 has a longer active-support window. Recheck host availability before locking production. |
| Server UI | Livewire 4; locked patch: 4.4.12 | The official Laravel Livewire starter kit supplies the authentication base. |
| Local interaction | Alpine.js 3 supplied by Livewire; bundled version observed: 3.17.6 | Do not add a second Alpine runtime. |
| CSS | Tailwind CSS 4; current patch observed: 4.3.5 | Use its Vite plugin and CSS-first theme declarations. |
| Database | MySQL with utf8mb4 and PDO MySQL | Verify the production database version and limits against the chosen Hostinger plan. |
| Authentication | Laravel's official Livewire starter kit, customized | It is built on Livewire 4 and Tailwind; retain Laravel policies and email verification. |
| AI | Laravel AI SDK v1 behind an application contract, introduced only in the AI phase | Recheck provider compatibility, structured-output support, prices, region, and terms when Phase 9 is approved. |

The current foundation dependencies are pinned in `composer.lock` and `package-lock.json`. Re-resolve and review version-sensitive dependencies when a later implementation phase is approved.

## Implemented foundation boundary

The verified foundation contains Laravel/Livewire, Blade, Tailwind 4 tokens, local UI components, a development-only component reference, and the responsive shell. Phase 3 identity/workspace features and Phase 4 project/page URL registration are implemented with workspace-scoped policies and additive migrations. They store project URL references only; they do not visit those URLs. Phase 5 stores immutable workspace-scoped reports of saved design-system data and private JSON/HTML downloads; it has no scan results. Phase 6 has normalized workspace-backed design-system persistence, primitive/semantic token references, registered component mobile mappings, a saved bounded mobile breakpoint, allow-listed component motion presets, labs, snapshots, imports, a bounded section builder using existing JSON, and deterministic saved-data exports; the full Studio remains in progress. Phase 7 stores curated catalog products and versions separately from tenant design systems, with private user favorites and structured preview data; admin includes actual counts/activity, user/workspace directories, guarded membership operations, mutable catalog/compliance feature flags, read-only failed-job metadata, protected package fulfillment, and selected-success security event history. Phase 8 compares saved design-system tokens to imported data/local fixtures and stores immutable scoped results; it does not scan pages. All 32 migrations report `Ran` on the current local MySQL schema, which has 43 tables. Migrations 000021-000028 add platform controls, billing, private marketplace fulfillment, security events, token layers, mobile mappings, and motion settings; locked integrations stay off. Browser capture, AI-provider execution, live payments, and live monitoring remain gated. Implemented dependencies and routes are recorded in phase reports and ADRs.

## Architecture shape

Use a modular Laravel monolith. Business boundaries organize code, migrations, policies, and routes; they are not separate deployables or a package-per-module structure.

1. **Presentation:** Blade layouts and components, Livewire pages/forms/tables, Alpine for local interaction, and Tailwind tokens.
2. **Application:** focused actions coordinate use cases; DTOs validate boundaries; jobs execute slow work.
3. **Domain:** Eloquent models and rules for identity, workspaces, projects, audits, design systems, commerce, and entitlements.
4. **Infrastructure:** MySQL, Laravel private storage, database queue, scheduler, mail, browser provider, AI provider, and later payment adapters.
5. **Cross-cutting:** authentication, workspace selection, policies, rate limits, localization, activity logging, notifications, and metering.

Browser, AI, storage, and payment providers are replaceable adapters. Provider-specific response types must not escape the adapter boundary. Domain rules for scoring, entitlement decisions, and workspace authorization remain in FORMIQ.

## Business module map

| Module | Owns | Depends on |
|---|---|---|
| Identity | Users, verification, sessions, account lifecycle | Laravel authentication |
| Workspaces | Membership, invitations, roles, active workspace | Identity |
| Projects | Client sites, inspected page lists, project settings | Workspaces |
| Website Intelligence | Scan requests, capture pipeline, measurements, issues, immutable scores | Projects, browser contract, queue |
| Design Tokens | Token values, semantic mapping, import/export validation | Workspaces or curated system |
| Component Intelligence | Candidate classification, visual fingerprints, confidence | Website Intelligence |
| Design System Studio | Drafts, versions, shared Button/Input/Card registry, themes, previews, deterministic packages | Design Tokens, Component Intelligence, pinned read-only Button Library metadata |
| Marketplace | Curated products, licenses, previews, package access | Design System Studio, Billing/entitlements |
| Compliance | Rules, exceptions, comparisons, result snapshots | Website Intelligence, Design Tokens |
| Visual Regression | Approved baselines and deterministic screenshot comparisons | Website Intelligence, private storage |
| AI Engineering | Evidence-grounded recommendations, provider usage, prompt safety | Audit issues, AI contract, usage limits |
| Billing | Plans, purchases, payment records, credits, entitlements | Workspaces, Marketplace |
| Reports | Audit snapshots, branded reports, revocable shares | Audits, Compliance |
| Notifications | Email and in-app notices | Identity, Workspaces |
| Administration | Curated publishing, access management, job and cost visibility | Policies and the modules it administers |

Dependency rule: foundational identity and workspace modules do not depend on product modules. Marketplace does not create or own audit evidence. Admin screens call the same authorized application actions as user screens.

## Proposed Laravel structure

Keep Laravel conventions recognizable. Models stay in app/Models while the domain surface is small; do not create generic repositories or one package per domain.

    app/
      Actions/
      Data/
      Enums/
      Events/
      Http/Controllers/{Public,Workspace,Admin}/
      Jobs/
      Livewire/{Public,Workspace,Admin}/
      Models/
      Notifications/
      Policies/
      Providers/
      Rules/
      Services/
        Browser/{Contracts,DTOs,Providers}/
        AI/{Contracts,DTOs,Providers}/
        Payments/{Contracts,DTOs,Providers}/
        Storage/
      Support/{Authorization,Localization,Metering}/
    database/{factories,migrations,seeders}/
    lang/{en,fr,ar}/
    resources/
      css/app.css
      js/app.js
      views/{components,layouts,livewire,mail}/
    routes/{web.php,admin.php,console.php}
    storage/app/private/{screenshots,packages,reports}/

Add a bounded-context folder under app/Actions or app/Services only when a domain has enough real behavior to benefit. Keep browser and AI credentials in environment-backed configuration; workspace-provided integrations are encrypted at rest.

## Request and scan flow

1. A user selects a workspace and project, validates a public HTTP(S) URL, selects pages/viewports/categories, and confirms the applicable usage cost.
2. A transaction checks the workspace policy, verified-user requirement, rate limits, entitlements, credit balance, and idempotency key. It reserves usage and creates an audit in a queued state.
3. A database queue job sends a bounded capture request through BrowserProvider. The Laravel web request does not launch a browser or wait for a crawl.
4. A provider adapter returns a validated capture DTO: final URL, viewport, response metadata, selected computed styles, bounded DOM/component candidates, and private screenshot objects.
5. Deterministic analysis produces versioned measurements, issues, confidence, and category scores. Unavailable evidence is recorded as unavailable; it never counts as a pass.
6. The audit snapshot becomes immutable. User issue dispositions, compliance exceptions, and later audit runs are separate records.
7. Livewire pages paginate and load audit details on demand; large evidence sets and screenshots are fetched through authorized endpoints.

The marketing URL form can retain a URL across sign-up, but it does not launch an anonymous scan. A verified, rate-limited workspace request must exist before browser usage is incurred.

## Public, workspace, and admin routes

### Public and authentication

- GET /, /{locale}, and localized marketing pages: home, auditor, Design DNA, marketplace, studio, AI Fix, agencies, pricing, docs, blog, contact, FAQ, and legal.
- GET /buttons and /buttons/{id}/preview: public, paginated read-only Uiverse button snapshot, served from committed static data with isolated previews.
- GET /marketplace and GET /marketplace/{product-slug}: authenticated, verified first-party catalog, filters, product details and structured previews.
- PUT/DELETE /marketplace/{product-slug}/favorite: authenticated, verified per-user favorites.
- /admin/marketplace/*: verified users allowed by the configured platform-admin email list can manage marketplace categories/products and publish immutable versions; each change records limited activity metadata.
- /admin and /admin/{activity,users,workspaces,permissions}: verified allowlisted platform administrators can view actual counts/activity, search user/workspace records, and manage non-owner workspace memberships. Owner transfer stays in the workspace ownership flow.
- /compliance/*: workspace-authorized local token/fixture comparisons and private result downloads; no URL fetch or browser capture.
- POST /audit-intake: validate and retain the submitted URL briefly; require sign-in and a verified account before creating a billable scan.
- Authentication, registration, email verification, password recovery, and account confirmation use the chosen official Livewire starter kit.
- GET /r/{opaque-token}: report share endpoint with hashed token lookup, expiry, and revocation.

### Workspace application

Group routes under authenticated, verified, active-workspace middleware and policy checks:

- /app/overview, /app/projects, /app/activity
- /studio and `/design-systems` compatibility routes for workspace-scoped authoring; JSON imports and ZIP downloads pass through policy-checked controller actions
- /app/audits, /app/design-dna, /app/compliance, /app/monitoring
- /app/studio, /app/design-systems, /app/components, /app/marketplace
- /app/ai-fix, /app/ai-instructions, /app/exports
- /app/reports, /app/team, /app/billing, /app/settings

The marketplace preview uses database snapshots from the curated catalog. Each newly published first-party version requires administrator-entered license terms, which are stored with a content hash. An administrator uploads a ZIP package for that version to the private local disk; the server does not extract it. The buyer accepts the exact license hash when placing an order. Free products create a zero-charge paid order and entitlement; premium products remain locked until an allowlisted administrator verifies an offline payment. Download requests require a matching paid order, active workspace entitlement, accepted license, version/package snapshot, and workspace access policy. Customer and admin histories record the request time and package hash; they do not claim transfer completion.

Billing uses dedicated plan/order/payment/subscription/entitlement/credit models and application services. The `/billing` page is scoped to the current workspace; workspace owners/admins can place plan and marketplace orders and submit offline payment records. The `/admin/billing` page is allowlist-protected and manages plans, verifies/rejects manual payments, and records bounded credit adjustments. New workspaces and the additive billing migration receive the zero-price Free plan. No payment provider or recurring charge is connected; see ADR-0020 and ADR-0021.

Downloads are authorized application actions that stream or redirect to short-lived private object access. A guessed storage key is never sufficient.

### Administration and webhooks

- /admin/*: authenticated, verified platform administrators only. Marketplace and membership mutations use an explicit Gate, validation, transactions where needed, and bounded activity records.
- /webhooks/{provider}: narrow provider endpoints with signature verification, replay/idempotency protection, and no session-cookie authorization.
- Keep routes web-first for the MVP. Add a versioned public API only for a concrete integration need.

## Localization and tenancy

Use one membership table with workspace roles Owner, Administrator, Designer, Developer, and Client Viewer. Owner and Administrator can manage access; role rules are explicit policies. Every workspace-owned row carries workspace_id directly or is reached through a parent that is scoped to the active workspace. Resolve nested resources through their parent, and test cross-workspace access at each policy boundary.

Use English, French, and Arabic translation catalogs. Store a user's locale preference; render Arabic with document direction RTL and localize dates, numbers, currencies, and invoice fields. Currency is stored in a normalized ISO code and amounts are stored as integer minor units plus a currency snapshot.

The public Uiverse Buttons snapshot is shared static source material, not workspace data. The web process reads the committed manifest and only the current page's snippets; previews are returned through a dedicated restrictive-CSP route. Updating the snapshot is an offline reviewed import from a pinned upstream commit. See ADR-0005.

## External browser API integration plan

The browser provider is a high-risk architecture gate. Start with a narrow feasibility spike before building dependent modules.

- Define BrowserProvider operations for creating a bounded capture, fetching a completed result, and cancellation. Require request IDs and idempotency.
- Capture rendered browser evidence with a pinned viewport and fixed internal instrumentation. Collect only required computed properties, visible text styling, bounding boxes, DOM structure, candidate selectors, page metadata, and screenshots.
- Do not store full HTML by default. Bound page count, depth, bytes, redirects, navigation duration, resource count, screenshot size, and total browser time.
- Use a fresh isolated session for each scan. Do not reuse cookies, profile state, credentials, or local storage.
- The provider must support network egress controls that cover top-level navigation, redirects, DNS resolution, and every subresource connection. App-side URL checks alone are insufficient.
- The spike must demonstrate blocking for loopback, private and reserved IPv4/IPv6 ranges, link-local and metadata endpoints, redirect chains, DNS rebinding, and blocked subresources. If the external service cannot enforce those controls, route the browser workload through a separately isolated service with controlled egress; do not ship scanning on that provider.
- Run the same deterministic test fixture through at least two runs to check repeatability and report which fields are measured versus inferred.
- Compare candidate providers on API capture fidelity, network egress policy, screenshot retention, regions, DPA, timeout limits, rate limits, concurrency, and real volume pricing. Provider names in DEPLOYMENT.md are cost references only, not selections.

## MVP boundary

The initial product uses deterministic color, typography, spacing, responsive, and basic accessibility rules. It clearly labels inferred component classes, excludes authenticated/private pages, and reports incomplete measurements. Design DNA derives from the same captured evidence. AI Fix is advisory and is implemented only after the evidence pipeline is stable.

The first marketplace contains original administrator-published products only. Live payments, multi-vendor publishing, complete accessibility certification, automated code changes to third-party sites, and full visual-regression scheduling are later work.
