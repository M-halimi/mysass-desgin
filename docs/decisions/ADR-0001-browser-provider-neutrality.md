# ADR-0001: Keep browser capture provider-independent

- Status: APPROVED for Phase 1 investigation; no vendor selected
- Date: 2026-12-07
- Phase/task: Phase 1, tasks 1.2-1.9

## Decision

Define a narrow provider-independent capture boundary for the Phase 1 proof of concept. Select no commercial provider until it demonstrates rendered desktop/mobile capture, computed CSS and DOM evidence, bounded execution, and enforceable SSRF protections.

## Context

FORMIQ needs real rendered browser data, but scanning user-submitted URLs creates SSRF risk. The application is intended to run on shared PHP hosting, which must not host a persistent browser or Node process. Provider network controls, retention, region, limits, and cost are not yet verified.

## Alternatives considered

1. Couple the PoC directly to Browserbase.
2. Couple the PoC directly to Cloudflare Browser Rendering.
3. Build/run a self-hosted browser on the shared host.
4. Keep a small adapter boundary and compare managed candidates before selection.

## Rationale

Option 4 preserves a replaceable seam and allows a security-first comparison. Options 1 and 2 risk committing before proving egress policy. Option 3 conflicts with the shared-hosting constraints and increases operational risk.

## Advantages and disadvantages

- Advantages: test evidence can be compared consistently; no production module depends on an unverified vendor; swap cost remains bounded.
- Disadvantages: a small adapter adds initial work; provider capabilities may force a separate isolated worker service.

## Security and performance

The provider must enforce destination checks for navigation, redirects, DNS/connect, and all subresources. Client-side or browser interception alone is not sufficient. Requests must be bounded by pages, time, bytes, resources, and concurrency. One isolated browser session per capture is preferred.

## Operational costs and dependencies

No paid provider is approved. A future selection depends on credentials, provider documentation, privacy/DPA/retention review, and a cost estimate at expected scan volume.

## Affected modules

Phase 1 PoC only. Later Website Intelligence depends on the approved capture contract.

## Replacement, migration, and rollback

Provider-specific logic stays behind the adapter. Changing provider replaces the adapter and its conformance checks; captured evidence uses a versioned neutral DTO. Roll back by disabling the PoC/provider configuration and retaining only non-sensitive test artifacts. No database migration is required.

## Approval status

The user approved Phase 1, not a vendor choice or paid service activation.
