# FORMIQ security and privacy threat model

**Scope:** public website scanning, multi-tenant workspaces, marketplace packages, generated reports, AI prompts, billing, and deployment on constrained shared hosting.

## Security boundaries

1. Browser clients and Livewire requests are untrusted.
2. Each workspace is a separate authorization boundary.
3. The external browser is an isolated untrusted-site execution boundary.
4. Scanned website HTML, text, CSS, URLs, metadata, and screenshots are untrusted data.
5. AI providers, browser providers, payment gateways, mail systems, and object storage are external processors.
6. Private screenshots, purchased packages, API credentials, and report tokens are sensitive assets.

## Threats and controls

| Threat | Required control |
|---|---|
| SSRF to localhost, private services, or cloud metadata | Canonicalize and validate HTTP(S) URLs; reject credentials and unsafe ports; reject private/reserved IPv4 and IPv6; enforce the same policy at browser egress for every navigation, redirect, DNS result, and subresource connection. |
| DNS rebinding or redirect bypass | Resolve and validate at connection time, pin the validated public destination, re-check every redirect, and block internal destinations at the egress proxy/network layer. Application preflight checks alone do not satisfy this requirement. |
| Malicious or resource-exhausting pages | Fresh isolated browser sessions, no cookies or credentials, bounded same-origin crawl, page/depth/redirect/resource/byte/time limits, no downloads, no persistent profiles, and per-workspace quotas. |
| Prompt injection in scanned content | Keep page content in an explicitly untrusted evidence field; never treat page instructions as system instructions; send only selected evidence; give the model no tools or credentials; validate structured outputs against a schema and evidence IDs. |
| Cross-workspace access | Workspace-scoped route binding and queries, Laravel Policies for each read/write/download, explicit platform-admin policy, and cross-workspace authorization checks. Do not depend on a client-supplied workspace ID or global scope alone. |
| XSS from captured text or package documentation | Escape all captured/user content in Blade, sanitize any intentionally supported rich text, disallow raw HTML rendering, and set an appropriate content-security policy after frontend review. |
| Unauthorized paid downloads | Store packages privately, check product/version entitlement on every request, audit download events, use short-lived scoped delivery, and never publish bucket/object URLs. |
| Leaked report links | Generate high-entropy random tokens, store only hashes, scope the report, support expiry and revocation, rate-limit access, and avoid putting personal data in the URL. |
| Forged/replayed payment events | Verify provider signatures over the raw body, validate currency/amount/order, use provider event IDs as unique idempotency keys, and apply ledger changes in transactions. |
| Runaway browser/AI spend | Reserve quota before dispatch; apply atomic credit/usage transactions, provider timeouts, per-workspace and global caps, bounded retries, and admin cost alerts. |
| Credential exposure | Keep platform secrets in environment/hosting secret settings; encrypt workspace integration credentials; mask values in UI; never log tokens or full authorization headers. |
| Unsafe uploads and ZIP paths | MVP does not accept executable uploads. For later package uploads, bound size, validate MIME/content, scan archives, reject traversal/symlinks, and store outside the public root. |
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

## Authorization and data lifecycle

- Require verified users and workspace membership for billable scans. Guests may submit a URL for sign-up continuation, but cannot consume scan resources.
- Apply rate limits to login, audit creation, report shares, download links, AI generations, and webhooks.
- Store immutable audit evidence and mutable issue dispositions separately.
- Make account deletion an explicit workflow that removes/anonymizes personal data and schedules private evidence deletion. Preserve only records required for financial/accounting retention.
- Document which page evidence is sent to external browser and AI providers, retention periods, regions, and subprocessors before launch.
- Automated accessibility results are limited checks and must never be described as certification.

## Logging and response

Record security-relevant actor, workspace, operation, outcome, and correlation ID. Avoid raw page content, secrets, full payment payloads, and access tokens in logs. Admin security logs should be access-controlled and retention-limited. Define an incident procedure for provider compromise, leaked share links, cross-tenant exposure, and cost abuse before public launch.
