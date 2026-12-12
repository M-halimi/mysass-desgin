# ADR-0002: Provider-independent browser egress security boundary

- Status: IN_PROGRESS; proposed architecture, implementation and provider selection require evidence and approval
- Date: 2026-12-07
- Scope: Phase 1 browser provider feasibility

## Context

FORMIQ must render untrusted public pages without allowing their navigation, redirects, DNS answers, or subresources to reach private services, metadata endpoints, the FORMIQ app/database, provider control planes, or another tenant's job. The current harness is fixture-only. Existing provider documentation research does not establish complete private/reserved-address rejection, DNS pinning, or protection for every browser connection.

## Decision proposed

Require a provider-independent egress policy as the security boundary for any live browser scan. The browser must not have direct egress. A controlled resolver and egress proxy/firewall must validate the full destination set, pin an approved public address to the connection, verify the peer, and apply the same checks to every redirect and browser-originated request. Provider allowlists, navigation policies, and session isolation remain defense in depth. Fail closed if the enforcement path cannot be proven.

This is a proposed architecture, not approval to provision a proxy, choose a provider, access websites, use credentials, or make paid calls. The current fixture model does not implement it.

## Alternatives considered

1. **Provider hostname allowlist only:** easy to configure and low operational cost, but hostname rules do not by themselves prove private-IP rejection, DNS pinning, or coverage of all resources. Rejected as the sole SSRF boundary.
2. **Application URL preflight only:** inexpensive and useful for early rejection, but vulnerable to resolution/connect races and provider-side DNS differences. Rejected as the sole boundary.
3. **Browser request interception only:** useful telemetry and defense in depth, but may be bypassed by browser/provider traffic paths and does not establish the remote peer. Rejected as the sole boundary.
4. **Independent egress proxy/firewall plus provider controls:** strongest provider-neutral option and independently testable, but adds infrastructure, operational ownership, latency, monitoring, and possible provider compatibility/cost. Proposed for evaluation; not yet selected or implemented.

## Security and performance consequences

- Requires all browser traffic to traverse a controlled path and blocks direct DNS, QUIC/UDP, arbitrary ports, and internal/metadata destinations.
- Adds DNS/connect latency and proxy capacity requirements; measure before choosing a provider/plan.
- Must handle IPv4, IPv6, CNAME chains, mixed DNS sets, TLS hostname validation, redirects, WebSockets, and peer pinning consistently.
- Logs should record bounded policy decisions and connection metadata without raw page content or credentials.
- Isolation and quotas remain necessary; an egress proxy does not prevent browser compromise or provider-side data retention.

## Costs, dependencies, and affected modules

- Potential cost: proxy/firewall compute, traffic, observability, provider session fees, and engineering/operations. No cost is approved or estimated as a commitment.
- Dependencies: a provider that can route browser egress through the controlled path; controlled resolver behavior; firewall/proxy telemetry; isolated test fixtures; credentials and contract review before live data.
- Affected modules if approved: future `tools/browser-poc/` provider adapter and test harness; later scan job/provider boundary; deployment/network architecture. No Laravel module or database schema is affected now.

## Evidence required before approval/implementation

Demonstrate the Phase 1 security architecture's URL, mixed DNS, rebinding, redirect, IP range, subresource, egress bypass, resource budget, and job isolation cases with a controlled environment. Record exact configuration, test commands, deny/peer logs, plan terms, latency/cost, DPA/retention, and residual risk. No external website is required for the initial controlled tests.

## Migration, replacement, and rollback

Keep provider-specific session creation behind the provider-neutral capture contract. The egress layer must have a stable destination-policy interface so a provider can be replaced without changing evidence/result contracts. If the proxy path proves incompatible or cannot meet latency/security needs, stop live scans, revoke credentials, remove routing/configuration, and reassess another controlled boundary; do not fall back to allowlists or browser interception alone. Rollback of this proposed ADR/documentation is removal of this file and its links; no running service exists to roll back.

## Approval status

No provider selected. No infrastructure provisioned. No credentials or paid services used. User approval is required before implementing a major provider/egress architecture or conducting externally authorized live capture.
