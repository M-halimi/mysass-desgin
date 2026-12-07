# FORMIQ architecture

**Status:** proposed Phase 0 architecture, reviewed 7 December 2026. This is a greenfield plan; no Laravel code exists in the workspace.

## Product boundary

FORMIQ connects the design engineering lifecycle:

**Discover -> Inspect -> Standardize -> Implement -> Validate -> Monitor**

The core value is evidence-based inspection of public, rendered pages; a measurable Design DNA profile; editable and versioned design systems; compliance checks; and AI implementation guidance grounded in real audit evidence. Marketplace inventory is first-party curated content. Multi-vendor publishing and authenticated-site scanning are outside the MVP.

## Stack decision snapshot

| Layer | Proposed baseline | Verification |
|---|---|---|
| Framework | Laravel 13; current patch observed: 13.45.0 | Current PHP requirement is 8.3+; the support table lists PHP 8.3-8.5. |
| Runtime | PHP 8.4 minimum project constraint; use PHP 8.5 where the host supports it | PHP 8.4 is entering security-only support at the end of 2026; PHP 8.5 has a longer active-support window. Recheck host availability before locking production. |
| Server UI | Livewire 4; current patch observed: 4.4.11 | Packagist metadata includes Laravel 13 support. |
| Local interaction | Alpine.js 3 supplied by Livewire; bundled version observed: 3.17.6 | Do not add a second Alpine runtime. |
| CSS | Tailwind CSS 4; current patch observed: 4.3.5 | Use its Vite plugin and CSS-first theme declarations. |
| Database | MySQL with utf8mb4 and PDO MySQL | Verify the production database version and limits against the chosen Hostinger plan. |
| Authentication | Laravel's official Livewire starter kit, customized | It is built on Livewire 4 and Tailwind; retain Laravel policies and email verification. |
| AI | Laravel AI SDK v1 behind an application contract, introduced only in the AI phase | Recheck provider compatibility, structured-output support, prices, region, and terms when Phase 9 is approved. |

Version facts and references are listed at the end of DEPLOYMENT.md. These are a snapshot, not a substitute for a fresh dependency resolution and lock file when an implementation phase begins.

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
| Design System Studio | Drafts, versions, components, themes, previews | Design Tokens, Component Intelligence |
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
- GET /marketplace/{product-slug}: public curated product detail and previews.
- POST /audit-intake: validate and retain the submitted URL briefly; require sign-in and a verified account before creating a billable scan.
- Authentication, registration, email verification, password recovery, and account confirmation use the chosen official Livewire starter kit.
- GET /r/{opaque-token}: report share endpoint with hashed token lookup, expiry, and revocation.

### Workspace application

Group routes under authenticated, verified, active-workspace middleware and policy checks:

- /app/overview, /app/projects, /app/activity
- /app/audits, /app/design-dna, /app/compliance, /app/monitoring
- /app/studio, /app/design-systems, /app/components, /app/marketplace
- /app/ai-fix, /app/ai-instructions, /app/exports
- /app/reports, /app/team, /app/billing, /app/settings

Downloads are authorized application actions that stream or redirect to short-lived private object access. A guessed storage key is never sufficient.

### Administration and webhooks

- /admin/*: authenticated platform administrators only; each mutating action has a policy and audit log entry.
- /webhooks/{provider}: narrow provider endpoints with signature verification, replay/idempotency protection, and no session-cookie authorization.
- Keep routes web-first for the MVP. Add a versioned public API only for a concrete integration need.

## Localization and tenancy

Use one membership table with workspace roles Owner, Administrator, Designer, Developer, and Client Viewer. Owner and Administrator can manage access; role rules are explicit policies. Every workspace-owned row carries workspace_id directly or is reached through a parent that is scoped to the active workspace. Resolve nested resources through their parent, and test cross-workspace access at each policy boundary.

Use English, French, and Arabic translation catalogs. Store a user's locale preference; render Arabic with document direction RTL and localize dates, numbers, currencies, and invoice fields. Currency is stored in a normalized ISO code and amounts are stored as integer minor units plus a currency snapshot.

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

