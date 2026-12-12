# FORMIQ security and privacy threat model

**Scope:** public website scanning, multi-tenant workspaces, marketplace packages, generated reports, AI prompts, billing, and deployment on constrained shared hosting.

## Current application boundary

The application includes workspace and project data protected by membership checks, explicit Laravel Policies, workspace-scoped queries, and additive database constraints. Project URLs are stored as normalized references only; there is no URL fetch, scanner, browser job, or SSRF enforcement. The local app-preview and component-reference routes are registered only in `local` and `testing`; a separate public `/buttons` route serves committed Uiverse snippets without request-time upstream calls or workspace data. The Phase 6 Design Studio implements policy-checked token import and deterministic ZIP export of saved design-system data; token values are validated by type before they reach CSS, including alpha colors, mobile sizes, a licensed font-family allow-list, legacy font-stack normalization, an allow-list of font weights, and a fixed stepped/fluid scale mode. Legacy Noto stacks map to known self-hosted variable-font family names; unknown font CSS values are rejected. The 320-1440px preview width stays client-local and is not persisted. Responsive breakpoints and generated `clamp()` CSS structure are application-owned rather than supplied by token input. ZIP packages reference font names but do not contain font binaries. Phase 5 reports are immutable snapshots of saved design-system data and have policy-checked JSON/HTML downloads; Phase 8 comparisons accept only bounded pasted tokens/local fixtures and explicitly do not scan websites or certify accessibility. No live scan, payment processing, or AI call is operational. The controls below remain release requirements for any future scanner and sensitive product delivery, not claims about scanner behavior.

## Security boundaries

1. Browser clients and Livewire requests are untrusted.
2. Each workspace is a separate authorization boundary.
3. The external browser is an isolated untrusted-site execution boundary.
4. Scanned website HTML, text, CSS, URLs, metadata, and screenshots are untrusted data.
5. AI providers, browser providers, payment gateways, mail systems, and object storage are external processors.
6. Private screenshots, purchased packages, API credentials, and report tokens are sensitive assets.

### Public Uiverse snapshot

- Treat imported snippet HTML and CSS as untrusted. The importer fails closed on script/frame/object/embed/form/meta/base/link tags, inline event handlers, and `javascript:` URLs.
- Catalog code is rendered escaped. The only raw HTML response is the dedicated preview page, inside a sandboxed iframe with script execution disabled.
- Preview responses set a restrictive Content-Security-Policy, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: no-referrer`. External image/font/connect sources are blocked; anchor destinations are removed in preview output while the copied source remains intact.
- Source files are stored outside the public document root. Normal page requests read the local snapshot only. Refreshes require a local upstream checkout, explicit commit SHA, and review of imported changes.
- The full upstream MIT notice and creator/source attribution are preserved. See ADR-0005 and `docs/licenses/THIRD-PARTY-NOTICES.md`.

### Workspace Design Studio

- Resolve design systems through the authenticated current workspace and enforce `DesignSystemPolicy` for reads, writes, import, publish, duplicate, delete, and export. A global model scope is not used as the authorization boundary.
- Validate imported JSON against the supported schema version, existing theme/token keys, expected value types, size bounds, and optimistic lock version. Reject unsafe or unknown values without partially updating saved data.
- Primitive-to-semantic mappings must resolve through the same theme, match token category and value type, and target a primitive row. Component mappings continue to accept semantic tokens only. Package CSS aliases are generated from validated saved references; token input is never treated as arbitrary CSS.
- Registered component mobile mappings may override only allow-listed fields with semantic tokens of the matching category. The saved mobile breakpoint is an integer bounded from 480px through 1024px (768px default); preview and export use the same validated value. Export interpolates only this numeric value and validated registry mappings. It accepts no user CSS, selector, media-query text, or breakpoint string.
- The section builder accepts only registered section types/styles, a maximum of 16 sections, and bounded text fields; it does not render user HTML or CSS. Section writes require the design-system update policy and optimistic lock version. Preview and exported HTML escape titles and copy.
- Render user token values through validated fields and CSS variables; do not render user-authored markup or execute scripts. One allow-listed registry defines Button/Input/Card fields, variants, and preview states for authoring and export.
- Read the static Button Library manifest through its validated catalog boundary. Studio displays only the catalog count and link. Packages include pinned metadata and source attribution with the MIT notice, but exclude community snippets; imported content is not executed in the Studio or exported preview.
- The current package format also contains validated token JSON, CSS/Tailwind 4 output, Button/Input/Card examples, an offline preview, usage/design/license documentation, AI instructions, and a SHA-256 manifest.
- Generate export archives outside the public document root, authorize each request, return `private, no-store`, and remove the temporary archive after streaming. Verify `ZipArchive` availability on any deployment host.
- Contrast ratios are limited token checks. They are not a complete accessibility audit or certification. Studio responsive and assistive-technology review remains pending.

### Saved-design-system reports

- Scope reports to saved FORMIQ design-system records. Each snapshot explicitly marks website scanning and compliance assessment as not performed and accessibility certification as not provided.
- Scope list/detail queries to the authenticated current workspace and authorize each generation, view, and download with Laravel Policies.
- Escape saved content in standalone HTML, block scripts and external resources with CSP, and return JSON/HTML as private, no-store downloads with nosniff.
- There is no public report token, share endpoint, or public storage path. The stored source SHA-256 identifies the source snapshot but is not a signature or tamper-proof audit guarantee.

## Threats and controls

| Threat | Required control |
|---|---|
| SSRF to localhost, private services, or cloud metadata | Canonicalize and validate HTTP(S) URLs; reject credentials and unsafe ports; reject private/reserved IPv4 and IPv6; enforce the same policy at browser egress for every navigation, redirect, DNS result, and subresource connection. |
| DNS rebinding or redirect bypass | Resolve and validate at connection time, pin the validated public destination, re-check every redirect, and block internal destinations at the egress proxy/network layer. Application preflight checks alone do not satisfy this requirement. |
| Malicious or resource-exhausting pages | Fresh isolated browser sessions, no cookies or credentials, bounded same-origin crawl, page/depth/redirect/resource/byte/time limits, no downloads, no persistent profiles, and per-workspace quotas. |
| Prompt injection in scanned content | Keep page content in an explicitly untrusted evidence field; never treat page instructions as system instructions; send only selected evidence; give the model no tools or credentials; validate structured outputs against a schema and evidence IDs. |
| Cross-workspace access | Workspace-scoped route binding and queries, Laravel Policies for each read/write/download, explicit platform-admin policy, and cross-workspace authorization checks. Do not depend on a client-supplied workspace ID or global scope alone. |
| XSS from captured text or package documentation | Escape all captured/user content in Blade, sanitize any intentionally supported rich text, disallow raw HTML rendering, and set an appropriate content-security policy after frontend review. |
| Unauthorized paid downloads | Store packages on the non-public disk, check paid order, workspace/version entitlement, accepted license hash, and package snapshot on every request, record download requests, and never publish storage paths or object URLs. |
| Leaked report links | Generate high-entropy random tokens, store only hashes, scope the report, support expiry and revocation, rate-limit access, and avoid putting personal data in the URL. |
| Forged/replayed payment events | Verify provider signatures over the raw body, validate currency/amount/order, use provider event IDs as unique idempotency keys, and apply ledger changes in transactions. |
| Runaway browser/AI spend | Reserve quota before dispatch; apply atomic credit/usage transactions, provider timeouts, per-workspace and global caps, bounded retries, and admin cost alerts. |
| Credential exposure | Keep platform secrets in environment/hosting secret settings; encrypt workspace integration credentials; mask values in UI; never log tokens or full authorization headers. |
| Unsafe uploads and ZIP paths | Only verified platform administrators can upload ZIP packages; require ZIP extension/MIME checks and a 50 MB bound, generate the storage path server-side, keep files outside the public root, and never extract package contents. Archive scanning is not implemented. |
| Sensitive evidence retention | Use private storage, least-privilege access, retention periods, deletion workflows, and limited provider retention. Do not store full source HTML by default. |

## SSRF release gate

The scanner is not production-ready until the external browser infrastructure proves all of the following in a repeatable test:

- URL allow rules accept public HTTP(S) sites while rejecting localhost and private/reserved IP ranges, IPv4-mapped IPv6, link-local addresses, and metadata endpoints.
- Redirects to a blocked destination are stopped before connecting.
- DNS answers that change between validation and connection cannot reach an internal destination.
- Images, fonts, scripts, iframes, fetch/XHR, prefetch, and other subresources cannot bypass the egress policy.
- The policy also blocks access to the FORMIQ app, its database, provider control planes, and other tenants' browser sessions.
- Sessions are disposable, isolated, bounded, and observable without recording secrets.

If the candidate provider does not expose enforceable network policy, run browser work in a separate service with an egress proxy and firewall rules that resolve and pin public destinations. A browser interception script alone is not a sufficient SSRF boundary.

The Phase 1 [provider-independent security architecture](docs/phases/phase-1-security-architecture.md) defines required URL/DNS/IP, redirect, subresource, egress, resource-limit, and job-isolation controls. Its [threat model](docs/phases/phase-1-threat-model.md) lists attack paths and evidence requirements. Local fixture-model tests are not live-browser or network-level verification and do not satisfy this release gate.

## Authorization and data lifecycle

- Require verified users and workspace membership for billable scans. Guests may submit a URL for sign-up continuation, but cannot consume scan resources.
- Apply rate limits to login, audit creation, report shares, download links, AI generations, and webhooks.
- Store immutable audit evidence and mutable issue dispositions separately.
- Make account deletion an explicit workflow that removes/anonymizes personal data and schedules private evidence deletion. Preserve only records required for financial/accounting retention.
- Document which page evidence is sent to external browser and AI providers, retention periods, regions, and subprocessors before launch.
- Automated accessibility results are limited checks and must never be described as certification.
- Marketplace browsing and favorites require authenticated, verified users. Public listings query published products only; draft details and mutations return not found.
- Marketplace product/version snapshots are separate from workspace-owned design systems. Render product text as escaped Blade output, and validate color values before placing them in preview CSS. Do not store or execute product HTML or scripts.
- Favorites are constrained by the current user and a unique user/product key. Demo seeding creates no purchase, entitlement, license grant, or download.
- Marketplace administration requires an authenticated, verified account whose normalized email is in `FORMIQ_ADMIN_EMAILS`; the empty default grants no administrative access. Routes and controller actions both enforce the Gate. Admin forms validate bounded structured JSON; activity records include only event and limited identifiers/status/version, never raw submissions or snapshots.
- The central Admin Control Center uses the same verified-email allowlist through `access-admin`; the environment allowlist cannot be edited from the web UI. Membership role changes are validated, transactional, and row-locked. Platform admin actions cannot transfer, demote, or remove workspace owners; owner transfer continues through the existing dedicated flow. Removing a member repairs their active-workspace pointer and records the event.
- The platform settings page exposes runtime configuration and only boolean presence for selected external credentials; it never renders secret values. Only the local marketplace catalog and local compliance flags can be changed. Live scanning, AI provider calls, live payment processing, and live visual monitoring are hard-locked off in application code and return disabled even if a database row is changed.
- The failed-jobs page selects and displays only job UUID, connection, queue, and failure time. It omits payload and exception fields, and exposes no retry or delete action.
- Billing orders and entitlement/credit writes are workspace-scoped, transactional, row-locked where balances or payment state change, and protected by database idempotency keys. Only a platform administrator can verify a manually reported payment. The customer cannot set the amount/currency or paid status. External references are shown only to platform administrators and are excluded from activity metadata. No gateway credentials, receipt uploads, or live charges exist.
- Admin activity merges the existing workspace and marketplace activity sources. It is a bounded application activity log, not tamper-proof security audit storage; workspace membership events currently do not retain old/new role values. Do not present it as a complete security log.
- `/admin/security-events` reads a separate application-level append-only table for selected successful membership, feature-flag, marketplace/package, and billing mutations. The model blocks Eloquent updates/deletes, and there is no mutation UI; a database administrator can still alter rows. The log omits IPs, user agents, payment references, credentials, raw submissions, and denied attempts. It is not a tamper-proof or complete forensic audit system; define retention and incident response before launch.
- Compliance comparison accepts bounded pasted JSON or a local fixture only. It does not request user-provided URLs, execute content, or claim browser-derived measurements.
- Premium product orders are recorded offline; no live payment provider or charge is connected. Non-demo products become downloadable only when an administrator publishes explicit terms for a product version and uploads its private package. Every download request checks workspace access, paid order status, the version entitlement, the accepted terms hash, and package snapshot, then records a request event. Demo previews grant no reuse rights. Archive scanning and production storage/retention controls still require deployment review.

## Logging and response

Before launch, ensure security-relevant events include actor, workspace, operation, outcome, and request correlation; avoid raw page content, secrets, full payment payloads, and access tokens. The current application event table does not yet provide request correlation, denied-attempt capture, tamper-proof integrity, or retention automation. Keep admin log access restricted and define retention and incident procedures for provider compromise, leaked share links, cross-tenant exposure, and cost abuse before public launch.
