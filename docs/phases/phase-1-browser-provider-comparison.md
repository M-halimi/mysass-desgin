# Phase 1 Task 1.2 - Browser provider comparison

- Status: VERIFIED as a documentation comparison only
- Reviewed: 2026-12-07
- Candidates: Cloudflare Browser Run (formerly Browser Rendering) and Browserbase
- No accounts, credentials, paid APIs, live page captures, or performance tests were used.

## Scope and limits

The comparison uses current public vendor documentation and pricing pages. It records documented capabilities, not measured capture fidelity, latency, timeout behavior, or cost per FORMIQ scan. No vendor is selected by this task. Phase 1's SSRF exit gate still requires a repeatable test of navigation, redirects, DNS rebinding, and every subresource.

## Comparison

| Area | Cloudflare Browser Run | Browserbase |
|---|---|---|
| Capture path | Quick Actions expose screenshot and rendered-content operations. Browser Sessions support Puppeteer, Playwright, and CDP for custom DOM and computed-style extraction. | Managed browser sessions support Playwright/CDP and related automation libraries. A FORMIQ harness can capture screenshots and inspect DOM/computed styles through the browser API. |
| Egress controls | Browser Session guardrails restrict HTTP/HTTPS requests to hostname allowlists and cover page dependencies such as scripts, images, APIs, and fonts. Guardrails are unavailable for Quick Actions. The public docs reviewed do not establish private/reserved-IP rejection, DNS answer pinning, or DNS-rebinding protection. | `allowedDomains` checks top-frame navigation only. Navigation Policies add main-frame, iframe, popup, and redirect-hop checks, but do not check page-originated requests such as images, scripts, fetch/XHR, or WebSockets. The documented custom proxy option could support a separately controlled egress proxy, but no such proxy is configured or tested. |
| Isolation | Browser sessions can use separate browser contexts; provider docs describe sessions on Cloudflare's global browser network. The precise per-scan isolation behavior must be exercised in the PoC. | Enterprise documentation states one browser per VM and that the VM is destroyed after each session. This is strong isolation evidence, but does not replace destination-level egress enforcement. |
| Limits and timeout | Workers Free includes 10 browser minutes/day. Workers Paid includes 10 browser hours/month; browser sessions have separate concurrency billing. Browser Run documents 60 seconds of inactivity by default, extendable to 20 minutes; Quick Actions navigation waits can be configured up to 60 seconds. Published paid defaults include 200 concurrent browsers, 3 new browser instances/second, and 30 Quick Actions requests/second. | The current pricing page lists 3 concurrent browsers, 1 browser hour, and a 15-minute session on Free; Developer lists 25 concurrent browsers and 100 browser hours. The session API exposes timeout configuration, but actual FORMIQ timeout behavior has not been measured. |
| Cost reference | Workers Paid starts at $5/month. Browser Run includes 10 hours/month, then $0.09/browser-hour; Browser Sessions also include 10 average concurrent browsers, then $2 per additional average concurrent browser/month. At the Phase 0 estimate of 25-50 browser hours/month, the arithmetic is $5 base plus about $1.35-$3.60 in browser-hour overage, assuming no concurrency overage. | Free: $0/month, 1 browser hour and 3 concurrent browsers. Developer: $20/month, 100 browser hours and 25 concurrent browsers, then $0.12/browser-hour. The pricing page currently lists 7-day data retention for Free and Developer; higher tiers have different retention and costs. |
| Retention and privacy | Browser Sessions process page content ephemerally and do not cache it. Quick Actions output is cached for five seconds by default (configurable up to one day); `/crawl` results are stored for 14 days; opt-in session recordings are kept for 30 days. Cloudflare publishes a customer DPA; the exact account/service terms still need review. | Session logging and recording default to enabled; they can be disabled at session creation. The pricing page lists 7-day retention for the Free and Developer tiers. Enterprise ZDR and BYOS options provide stronger artifact controls; the pricing page advertises DPA with Enterprise. Confirm the exact contract and retention coverage before transmitting FORMIQ evidence. |
| Region and deployment | Browser Run uses Cloudflare's global network; the public docs reviewed do not establish a selectable processing region for the browser session. REST/Worker access requires a Cloudflare account and token or Worker binding. | Enterprise docs list US West, US East, EU Germany, and Asia Singapore regions. The cloud API can be called from an external application; browser execution is not hosted on FORMIQ's shared PHP server. |

## Security assessment

Neither candidate is proven to meet FORMIQ's SSRF release gate from public documentation alone.

- Cloudflare Browser Run has the stronger documented hostname allowlist coverage for Browser Sessions because its guardrails apply to HTTP/HTTPS browser requests, including page dependencies. That is not proof of private-IP blocking or DNS pinning. Quick Actions cannot be used as the guarded capture path.
- Browserbase documents stronger per-session VM isolation, but its domain policies do not cover all subresource requests. Its custom-proxy support is a possible route to a controlled egress boundary; the proxy and browser path would need explicit tests for DNS resolution, redirects, IP literals, private/reserved ranges, and all subresources.
- The security requirement remains: validate the target at connection time and enforce a public-destination egress policy for every connection. App-side URL checks and browser interception alone are insufficient.

## Task disposition

Task 1.2 is complete as a desk comparison. No vendor is selected or recommended as ready for production. A technical test may prioritize Cloudflare Browser Session guardrails and Browserbase with an explicitly controlled proxy, using the same neutral harness and fixtures. Neither path may pass the security gate until the required SSRF cases are exercised and recorded.

Capture fidelity, real desktop/mobile screenshots, computed CSS, execution duration, timeout handling, resource limits, and scan costs remain unmeasured. The Phase 0 cost model is an estimate, not a benchmark.

## Official references

- [Cloudflare Browser Run guardrails](https://developers.cloudflare.com/browser-run/features/guardrails/)
- [Cloudflare Browser Run FAQ and retention](https://developers.cloudflare.com/browser-run/faq/)
- [Cloudflare Browser Run limits](https://developers.cloudflare.com/browser-run/limits/)
- [Cloudflare Browser Run pricing](https://developers.cloudflare.com/browser-run/pricing/)
- [Cloudflare Workers pricing](https://developers.cloudflare.com/workers/platform/pricing/)
- [Cloudflare Data Processing Addendum](https://www.cloudflare.com/cloudflare-customer-dpa/)
- [Browserbase allowed domains](https://docs.browserbase.com/platform/browser/security/allowed-domains)
- [Browserbase navigation policies](https://docs.browserbase.com/platform/browser/security/navigation-policies)
- [Browserbase IP allowlisting and custom proxies](https://docs.browserbase.com/platform/browser/security/ip-allowlisting)
- [Browserbase enterprise security](https://docs.browserbase.com/account/enterprise/security)
- [Browserbase zero data retention](https://docs.browserbase.com/account/enterprise/zero-data-retention)
- [Browserbase pricing](https://www.browserbase.com/pricing)
