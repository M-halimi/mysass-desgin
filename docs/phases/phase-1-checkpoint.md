# Phase 1 checkpoint

- Status: BLOCKED; Phase 1 is not complete
- Updated: 2026-12-07
- Branch: `phase/1-browser-provider-poc`
- Task 1.1 commit: `520bf1616ad1925c794e36c4ddf00aa17f88358d`
- Task 1.2 commit: `e534a1b86dd06bbec2a732654e01e9cafda600f8`
- Latest prior harness commit: `d46b500` (fixture capture harness)

## Task status

| Task | Status | Evidence or blocker |
|---|---|---|
| 1.1 Review architecture and establish Git baseline | VERIFIED | Baseline commit/tag/branch verified; `.gitattributes` added; existing EOF whitespace warnings removed; docs updated; commit `520bf16`. |
| 1.2 Compare browser-provider candidates | VERIFIED | Dated official-docs comparison in [provider comparison](phase-1-browser-provider-comparison.md); no live testing or provider selection. |
| 1.3 Implement isolated provider-independent browser PoC | BLOCKED | A local contract/fixture harness exists under `tools/browser-poc/`; it does not launch a browser or access a network. A provider credential and safe egress path are required for a live adapter. |
| 1.4 Real desktop/mobile screenshots | BLOCKED | Requires an authorized live provider session. |
| 1.5 DOM and computed CSS | BLOCKED | Requires an authorized live provider session. |
| 1.6 Navigation, redirect, DNS rebinding, and subresource SSRF tests | BLOCKED | No candidate's public docs prove the required private/reserved-IP and DNS/connect-time controls. A suitable provider control or isolated egress proxy must be available and tested. |
| 1.7 Fidelity, timing, timeout, resource, and cost measurements | BLOCKED | Documentation pricing is recorded; real execution measurements require live provider access. |
| 1.8 Privacy, DPA, retention, deployment compatibility | BLOCKED | Public terms are summarized; exact account terms and actual Hostinger outbound compatibility remain unverified. |
| 1.9 Provider recommendation ADR | NOT_STARTED | Depends on live capture, security, cost, and privacy evidence. |
| 1.10 Final verification and Phase 1 report | NOT_STARTED | Depends on the preceding gates. |

## Security documentation and fixture-model continuation

The provider-independent security architecture, threat model, provider decision framework, and readiness report are recorded in the linked Phase 1 documents. ADR-0002 proposes an independently controlled egress boundary; it is not an approved implementation or provider selection. A local-only policy fixture model and tests exercise representative address, redirect, mixed-DNS, rebinding, scheme, WebSocket, and subresource cases using injected values. These deliverables do not change Task 1.3-1.8 statuses and do not satisfy the browser/network SSRF release gate.

## Local verification

The fixture-only harness checks request/result bounds and refuses to label fixture data as a real screenshot. The local policy model tests check only its deterministic behavior for the covered fixtures. Neither output is browser evidence or network-level security evidence.

- `node --test --test-isolation=none tools/browser-poc/test/*.test.mjs` — 17 passed, 0 failed.
- `$files = Get-ChildItem tools/browser-poc -Recurse -Filter *.mjs; foreach ($file in $files) { node --check $file.FullName; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }; exit 0` — passed.
- `node tools/browser-poc/src/fixture-demo.mjs` exited 0 and printed `captureKind: fixture`, a zero-byte fixture screenshot descriptor, and example-only measurement data.
- `git diff --check` — passed for the current uncommitted changes.

No Laravel application or database was created or changed. No provider API, live scan, screenshot, DOM capture, computed CSS result, SSRF test, or measured provider cost is claimed.

No DNS resolution or network request was performed by the local fixture tests. The model's IP range set is intentionally incomplete and must not be used as a production destination filter.

## Next dependency

Continue only after provider credentials are supplied and paid use, if needed, is explicitly approved. Before a real capture, demonstrate a controlled egress path that blocks private/reserved destinations across navigation, redirects, DNS resolution/connect, and subresources. Neither candidate is selected by this checkpoint.

## Rollback

The code and docs are local and have no persistent service state. Remove `tools/browser-poc/` and revert its related task/status/changelog/checkpoint edits to roll back the local harness. The Task 1.1 and Task 1.2 commits remain independently reviewable.
