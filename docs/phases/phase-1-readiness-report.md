# Phase 1 - Security readiness report

- Status: BLOCKED; Phase 1 exit criteria are not met
- Updated: 2026-12-07
- Branch at review start: `phase/1-browser-provider-poc`; working tree was clean

## Task disposition

| Task | Status | Current evidence or blocker |
|---|---|---|
| 1.1 Review architecture and establish Git baseline | VERIFIED | Commit `520bf16`; baseline commit/tag/branch, repository policy, docs, and terminal recovery recorded. |
| 1.2 Compare browser-provider candidates | VERIFIED | Commit `e534a1b`; documentation comparison only, without provider selection or live tests. |
| 1.3 Implement isolated provider-independent browser PoC | BLOCKED | Fixture contract and new deterministic policy model exist. No real browser/provider execution or network path exists; local model tests do not fulfill the capture PoC. |
| 1.4 Verify real desktop/mobile screenshot capture | BLOCKED | No provider credentials/session and no authorized live capture. |
| 1.5 Verify DOM and computed CSS extraction | BLOCKED | No browser/provider session. |
| 1.6 Verify SSRF protections for navigation, redirects, DNS rebinding, and subresources | BLOCKED | No network-level egress boundary or end-to-end evidence. Fixture model tests cover examples only. |
| 1.7 Measure fidelity, execution time, timeout behavior, resource limits, and scan costs | BLOCKED | Requires controlled provider access and bounded test fixtures; no measured results. |
| 1.8 Evaluate privacy, DPA, retention, and deployment compatibility | BLOCKED | Exact account terms, selected plan, credentials, and Hostinger outbound/network compatibility are unavailable or unverified. |
| 1.9 Document recommended provider and alternatives in an ADR | NOT_STARTED | The decision framework is documented, but a recommendation is explicitly gated on security, privacy, cost, and capture evidence. |
| 1.10 Final verification and Phase 1 report | NOT_STARTED | Phase 1 exit conditions remain unmet. |

## Deliverables completed in this continuation

- Provider-independent security architecture, including URL/DNS/IP policy, redirect handling, subresources, egress, budgets, job isolation, evidence, and the provider/network-control distinction.
- Browser scanning threat model with attack scenarios, impacts, mitigations, verification methods, and residual risks.
- Provider decision matrix for Cloudflare Browser Run and Browserbase. No provider selected.
- Deterministic, local-only fixture policy model and tests for private IPv4, IPv4/IPv6 loopback, IPv4/IPv6 link-local, private redirect, mixed DNS, DNS rebinding simulation, invalid schemes, WebSocket scheme constraints, and common subresource classes.
- This readiness report. Deliverables do not change the Phase 1 task statuses above.

## Missing credentials and infrastructure

- No Cloudflare Browser Run or Browserbase credentials/account have been supplied or assumed.
- No approval for paid API use has been given; no paid API requests were made.
- No isolated browser session, controlled DNS fixture, policy proxy, egress firewall, peer-address telemetry, or independent network test environment is present.
- Hostinger outbound rules and deployment compatibility remain unverified.
- No external website was accessed for this continuation, and no network request was sent by the local tests.

## Required approvals and inputs before live work

- Explicit authorization before accessing external websites or transmitting page content to a provider.
- Provider credentials and explicit approval for paid use if the selected path incurs charges.
- Approval of any significant egress-proxy/provider architecture through a reviewed ADR, after a concrete test design and rollback are documented.
- Confirmation of the applicable DPA, retention, data region, session logging, and artifact handling before transmitting scan data.
- A controlled environment that can deny direct browser egress and collect resolver, proxy, firewall, and connected-peer evidence without changing system networking/security configuration.

## Remaining security risks

- Browser/provider DNS resolution could differ from application preflight and could rebind between validation and connect.
- Private/reserved IPv4/IPv6, metadata, transition, mapped, or organization-specific ranges may be reachable unless enforced at the actual network boundary.
- Redirects, WebSockets, and page-originated requests may bypass top-level navigation policies.
- Provider isolation, timeouts, response caps, cancellation, cleanup, costs, retention, and data processing terms are unverified for an actual plan.
- The local address fixture model intentionally has a limited range list and is not maintained as a production IP registry or security boundary.

## Rollback

No database, global Git configuration, system network/security settings, provider account, or external service was changed. Revert this documentation and remove `tools/browser-poc/src/ssrf-policy-fixture-model.mjs` plus its test to undo this continuation. The earlier Task 1.1, Task 1.2, and fixture-harness commits remain untouched.
