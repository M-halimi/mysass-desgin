# Known issues and blockers

## Open

- No Laravel application, live browser adapter, or provider integration exists. The fixture-only harness is documented below and is not a live PoC.
- Browser provider selection is pending capability, egress-security, privacy, and cost evaluation.
- No browser API credentials or provider infrastructure have been supplied. Live capture, real desktop/mobile evidence, timeout and cost measurements, and provider-side SSRF tests remain blocked. Public documentation alone does not establish a safe DNS/IP egress boundary for either candidate.
- The local PoC under `tools/browser-poc/` is only a provider-neutral contract and fixture runner. It does not launch a browser or make a network request; do not use its fixture output as capture evidence.
- Exact Hostinger plan capabilities remain unverified; this is outside Phase 1's capture PoC unless needed for a candidate comparison.

## Closed

- The Windows terminal helper failure is resolved. The requested PowerShell commands (`Get-Location`, `Get-Content README.md`, and `git status --short --branch`) ran successfully with exit code 0 on 2026-12-07. Git status, branch, baseline commit, and tag resolution also work in the current workspace.
- The Phase 0 baseline commit, tag, and Phase 1 branch are present and verified. No global Git configuration change was made for this task.
- The Node.js built-in test runner's default process isolation failed with `spawn EPERM` in this restricted terminal. The single-file suite passed using the documented in-process option `--test-isolation=none`; no OS, network, or runtime security settings were changed.
