# FORMIQ task tracker

Statuses: NOT_STARTED, IN_PROGRESS, BLOCKED, FAILED, VERIFIED, APPROVED. A task is VERIFIED only when its stated evidence exists.

## Phase 1 - Browser provider feasibility

- [x] 1.1 Review architecture and establish Git baseline — VERIFIED
- [x] 1.2 Compare browser-provider candidates — VERIFIED
- [ ] 1.3 Implement isolated provider-independent browser PoC — BLOCKED
- [ ] 1.4 Verify real desktop and mobile screenshot capture — BLOCKED
- [ ] 1.5 Verify DOM and computed CSS extraction — BLOCKED
- [ ] 1.6 Verify SSRF protections for navigation, redirects, DNS rebinding, and subresources — BLOCKED
- [ ] 1.7 Measure fidelity, execution time, timeout behavior, resource limits, and scan costs — BLOCKED
- [ ] 1.8 Evaluate privacy, DPA, retention, and deployment compatibility — BLOCKED
- [ ] 1.9 Document recommended provider and alternatives in an ADR — NOT_STARTED
- [ ] 1.10 Final verification and Phase 1 report — NOT_STARTED

No paid service may be activated without explicit user approval. Missing credentials or infrastructure must be recorded as BLOCKED, not represented as a successful test.

Task 1.3 has a fixture-only contract harness under `tools/browser-poc/`; it makes no browser or network requests and does not count as a completed capture PoC. Tasks 1.3-1.8 require provider access and a verified egress-control path before they can be completed.
