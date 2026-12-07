# Known issues and blockers

## Open

- No Laravel application, browser PoC, dependency manifest, or automated verification code exists.
- Browser provider selection is pending capability, egress-security, privacy, and cost evaluation.
- No browser API credentials or provider infrastructure have been approved or supplied.
- Live capture, real desktop/mobile evidence, timeout and cost measurements, and provider-side SSRF tests remain unverified because no provider account or credentials are available. Public documentation alone does not establish a safe DNS/IP egress boundary for either candidate.
- Exact Hostinger plan capabilities remain unverified; this is outside Phase 1's capture PoC unless needed for a candidate comparison.

## Closed

- The Windows terminal helper failure is resolved. The requested PowerShell commands (`Get-Location`, `Get-Content README.md`, and `git status --short --branch`) ran successfully with exit code 0 on 2026-12-07. Git status, branch, baseline commit, and tag resolution also work in the current workspace.
- The Phase 0 baseline commit, tag, and Phase 1 branch are present and verified. No global Git configuration change was made for this task.
