# Phase 1 - Provider-independent browser scanning security architecture

- Status: DESIGN DOCUMENTATION; not implemented or verified in a live browser/network
- Updated: 2026-12-07
- Scope: Security boundary for a future remote browser scan of a user-supplied public URL
- Related: [Threat model](phase-1-threat-model.md), [provider decision framework](phase-1-provider-decision-framework.md), [Phase 1 readiness](phase-1-readiness-report.md)

## Security objective

The scanner may render an authorized public web page while preventing the browser job from reaching loopback, private, reserved, link-local, metadata, FORMIQ, database, provider-control-plane, or other tenant resources. Every outbound connection created by the page must use the same destination policy. A URL preflight check or a browser request-interception hook alone is not a security boundary.

This document defines the required architecture independently of Cloudflare Browser Run and Browserbase. It does not claim that the current fixture harness implements any of these controls.

## Control layers

| Layer | Required behavior | Provider-level control | Independently verified control |
|---|---|---|---|
| URL admission | Parse an absolute URL; permit only HTTP/HTTPS navigation; reject credentials, unsupported ports, local names, malformed authority, and IP literals outside approved public ranges. Canonicalize IDNA and trailing-dot forms before policy evaluation. | Provider may expose URL/domain allowlists or navigation policy. | Application preflight plus a final check at the controlled egress boundary. App preflight alone is insufficient. |
| DNS resolution | Resolve the canonical hostname through a controlled resolver at connection time. Inspect the complete CNAME chain and every A/AAAA answer. Reject empty, malformed, mixed public/private, or otherwise disallowed answer sets. | Provider may resolve hostnames internally; public docs reviewed so far do not prove how every answer is screened. | Egress proxy/resolver records answers and applies the same IPv4/IPv6 policy before any connection. |
| Address policy | Deny loopback, private, shared-address, link-local, unspecified, multicast, documentation, benchmarking, reserved, transition/tunnel, IPv4-mapped IPv6, metadata, and organization-owned internal ranges. Default deny any range whose status is unclear. Maintain a versioned range source and review it against authoritative registries before live use. | A vendor may state that private destinations are blocked, but that statement must cover every browser connection and address family. | Independently controlled network policy denies these ranges and is tested with IPv4 and IPv6 fixtures. A hand-maintained application list is not the only enforcement layer. |
| DNS pinning and connection | Bind the validated DNS result to the actual connection. Preserve the original hostname for HTTP Host, TLS SNI, and certificate validation. Verify the connected peer address is one of the validated addresses. Do not permit a second browser-side lookup that can change the destination. | Provider may not expose resolution or peer-address controls. | Egress proxy performs resolve-validate-pin-connect, verifies peer address, and logs a bounded decision record. Browser direct egress is denied. |
| Redirects | Disable automatic redirect following where possible. For each hop, parse and canonicalize the new target, resolve again through the controlled resolver, apply the full address policy, and pin the new connection before following. Bound the number of hops and reject downgrade or unsupported schemes. | Navigation policies may validate some top-level or frame redirects. Confirm exact scope and behavior. | Proxy independently checks each request/connection; redirect fixture tests prove a private target is blocked before connect. |
| Subresources | Route image, script, stylesheet, font, iframe, media, fetch/XHR, worker, prefetch, beacon, WebSocket, and other browser-generated traffic through the same egress enforcement. Unsupported protocols and alternate ports are denied. | Provider guardrails/interception may cover some or all request classes; document coverage per class. | Firewall denies direct browser egress; proxy policy is exercised for every resource class, including WebSocket upgrade/connect behavior. Browser interception is defense in depth only. |
| Egress | Default deny. Permit only the minimum HTTP(S) traffic required for the scan through the policy proxy on approved ports. Deny direct DNS, UDP/QUIC, arbitrary TCP, cloud metadata, internal hostnames/ranges, FORMIQ app/database, provider control planes, and other tenant/session networks. Do not rely on DNS-only filtering. | Provider account policy and its network may provide controls but are not independently verified merely by documentation. | Separate egress network/firewall/proxy with observable allow/deny rules. Demonstrate that browser workers cannot route around it. |
| Limits | Enforce a wall-clock deadline, navigation and redirect count, request count, per-response bytes, aggregate downloaded bytes, page count/depth, screenshot size, CPU/memory, concurrency, and bounded retries. Stop reading a response when its byte budget is exhausted. A reported timeout value is not enforcement. | Provider session duration, concurrency, and response caps can be useful secondary limits. | Proxy/worker hard limits are measured with oversized, slow, and many-resource fixtures. The runner must terminate the session/job on deadline and release resources. |
| Job isolation | Use a disposable browser session/VM per job, with no shared cookies, credentials, profile, cache, service-worker state, downloads, or writable cross-job filesystem. Do not inject FORMIQ secrets. Destroy the browser and temporary artifacts after the job. Apply separate job identity, resource quota, and private artifact access. | Provider session/VM isolation is a candidate control; exact per-session behavior and cleanup need evidence. | Independently verify cross-job separation and destruction, deny lateral network paths, and check that artifacts are private and job-scoped. |
| Evidence and logs | Store only the minimum evidence required. Keep screenshots/artifacts private. Record policy version, target, redirect chain, resolver answer keys, proxy decision, peer address, and outcome without storing secrets or raw page content in broad logs. | Provider request/session IDs and logs can aid diagnosis, subject to retention terms. | Keep a bounded local decision log with correlation IDs, retention, and access controls. Compare it with fixture outcomes. |

## Address-validation sequence

1. Parse the submitted URL once with a standards-compliant URL parser. Permit `http:`/`https:` only; reject credentials, malformed/empty hosts, unsupported ports, local-only names, and invalid encodings. Normalize hostname case, IDNA, and trailing dots consistently.
2. If the host is an IP literal, canonicalize it and apply the complete IPv4/IPv6 policy before any request. Reject IPv4-mapped IPv6 and transition forms unless their embedded destination is independently proven safe; the default is deny.
3. For a hostname, resolve through the controlled resolver. Follow and record CNAMEs and collect all A and AAAA answers. Reject the entire resolution if any answer is invalid or disallowed; do not select only a public answer from a mixed set.
4. Pin an approved answer at the egress proxy, connect only to that address, preserve hostname-based TLS verification, then verify the socket peer against the pin. A fresh resolution must repeat the complete sequence.
5. Repeat the sequence for every redirect and every browser-originated resource connection. Each connection is a new policy decision.
6. Deny the request before opening a socket when a check fails. Fail closed on resolver, proxy, or policy errors.

## Provider controls versus independent proof

Provider allowlists, navigation policies, browser interception, and isolated sessions are useful defense-in-depth controls. They are provider-level controls whose behavior and scope must be documented and tested. They do not independently prove that private/reserved addresses are blocked, that DNS answers are pinned to the connection, or that all browser subresources use the policy.

Independent proof requires control of the network path: browser direct egress is unavailable; an egress proxy/firewall enforces the destination policy; the resolver and connection pin are observable; and controlled tests show blocked destinations never receive a connection. A screenshot or browser-level error message is not enough to prove the network did not connect.

## Required evidence before live navigation

- Exact provider plan, session mode, and network path are documented; the account and credentials are authorized.
- IPv4/IPv6 fixture matrix covers loopback, RFC1918/ULA, link-local, metadata, shared/reserved/documentation/transition ranges, IP literals, and mixed DNS answers.
- DNS rebinding fixture changes from a public answer to a private answer; the connected peer remains pinned or the second request is denied.
- Redirect cases include relative redirects, cross-host redirects, loops/limit, scheme change, and redirect to private/reserved addresses.
- Resource trace covers images, scripts, stylesheets, fonts, frames, XHR/fetch, workers, and WebSockets; blocked resource destinations do not connect.
- Firewall/proxy evidence confirms direct DNS, QUIC, alternate ports, metadata, internal app/database, and provider control-plane routes are unreachable.
- Slow and oversized fixtures demonstrate enforced deadline, byte, request, and session limits without retry amplification.
- Two concurrent jobs demonstrate no profile, cookie, storage, artifact, or network-state leakage.
- Results include exact commands, controlled fixture identity, policy version, timestamps, proxy decisions, and peer evidence. Do not use an external target until explicitly authorized.

## Current implementation boundary

`tools/browser-poc/src/ssrf-policy-fixture-model.mjs` is a deterministic fixture model. It consumes URL strings and injected DNS/IP values only; it has no resolver, socket, browser, proxy, or firewall integration. It is intentionally not the production policy implementation and cannot verify global address allocation status. Passing its tests verifies only the model's covered cases. Phase 1 Tasks 1.3-1.8 remain blocked until the live boundary is available and independently tested.

## Limits and rollback

This design adds no database schema, provider dependency, credential, service, or system network configuration. The fixture model and documentation are local-only and reversible by removing the model/tests/docs and restoring the related status notes. Any future egress proxy or provider architecture requires a separate reviewed ADR, security evidence, and approval before live use.
