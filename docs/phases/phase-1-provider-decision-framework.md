# Phase 1 - Provider decision framework

- Status: NO PROVIDER SELECTED
- Updated: 2026-12-07
- Evidence basis: Existing local [Task 1.2 desk comparison](phase-1-browser-provider-comparison.md); no external sites were accessed for this continuation

## Decision rule

Do not select a provider until the candidate path demonstrates every Phase 1 security gate with repeatable evidence. Vendor documentation is useful for narrowing options, but it does not count as independent network verification. A passing provider hostname allowlist or navigation policy cannot substitute for DNS pinning and egress enforcement over all browser connections.

## Comparison matrix

| Requirement | Cloudflare Browser Run | Browserbase | Evidence needed before decision |
|---|---|---|---|
| Documented navigation controls | Existing comparison records Browser Session guardrails with HTTP/HTTPS hostname allowlists; Quick Actions do not offer those guardrails. | Existing comparison records `allowedDomains` for top-frame navigation and Navigation Policies for main frame, iframe, popups, and redirect hops. | Confirm the selected session mode and exact policy behavior against the pinned plan/docs when external review is authorized. |
| Page-originated requests | Existing comparison says Browser Session guardrails cover dependencies such as scripts, images, APIs, and fonts. | Existing comparison says navigation policies do not inspect page-originated images, scripts, fetch/XHR, or WebSockets. | Capture request traces for image, script, stylesheet, font, iframe, XHR/fetch, worker, and WebSocket; prove blocked requests never connect. |
| Private/reserved IP and metadata rejection | Existing comparison found no public-doc proof of complete private/reserved-IP rejection. | Existing comparison found no proof that navigation policies block all private/reserved destinations. | Obtain provider-specific evidence and independently verify network-level deny behavior for IPv4 and IPv6 ranges. |
| DNS answer inspection and rebinding | Existing comparison found no proof of answer screening, DNS pinning, or rebinding defense. | Existing comparison found no proof of answer screening, DNS pinning, or rebinding defense. | Demonstrate mixed-answer rejection, resolve-validate-pin-connect, connected-peer verification, and rebinding denial using controlled DNS fixtures. |
| Egress path | Browser Session guardrails are a provider-level layer; separate network enforcement was not demonstrated. | Existing comparison notes a custom proxy as a possible route, but none is configured or tested. | Show browser direct egress is denied and all traffic crosses the independently controlled proxy/firewall; test DNS, QUIC, alternate ports, metadata, app/database, and control-plane routes. |
| Session isolation | Exact per-scan isolation still requires a PoC test. | Existing comparison records enterprise documentation describing one browser per VM and VM destruction after session. | Test cookie/cache/storage/filesystem/artifact isolation across jobs; capture lifecycle and cleanup evidence for the actual plan. |
| Limits and cost | Published limits/prices are in the existing comparison; execution duration and FORMIQ cost are unmeasured. | Published limits/prices are in the existing comparison; actual timeout and scan cost are unmeasured. | Measure bounded jobs, cancellation, retry behavior, concurrency, storage, and actual billing on an explicitly approved account. |
| Privacy, DPA, retention, region | Existing comparison summarizes public terms; exact account/service terms and processing region remain unverified. | Existing comparison summarizes public tiers/options; exact DPA, retention, logging, and region depend on selected plan. | Review the actual contract, DPA, retention, recording/log defaults, subprocessors, data region, deletion, and artifact handling before sending page data. |
| Current disposition | Candidate only; security gate not proven. | Candidate only; security gate not proven. | No selection until all mandatory security and privacy rows have evidence and the decision is documented in an approved ADR. |

## Decision record template

When evidence is available, record for each candidate: exact product/plan/session type; policy configuration; test date and controlled fixture version; navigation/redirect/DNS/subresource outcomes; proxy/firewall rules and logs; peer-address evidence; time/byte/request caps; isolation results; actual cost; retention/DPA/region; unresolved risks; rollback; and approval. A recommendation must include the rejected alternative and explain how the chosen path can be replaced without changing the provider-neutral capture contract.

## Current limits

No provider account, credentials, paid calls, provider session, or egress infrastructure are available in the current checkpoint. No provider is selected or recommended as ready. This matrix does not access either vendor or update the prior documentation research.
