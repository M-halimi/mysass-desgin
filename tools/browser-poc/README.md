# FORMIQ browser proof of concept

This folder contains the isolated, provider-neutral capture contract and a fixture-only runner. It is a Phase 1 research harness, not production scanning code.

## Current scope

- `capture-contract.mjs` validates bounded request/result shapes and distinguishes fixture output from real provider artifacts.
- `capture-runner.mjs` invokes any adapter that implements `capture(request)` and checks the normalized result.
- `fixture-provider.mjs` exercises the contract without launching a browser or making a network request.
- `ssrf-policy-fixture-model.mjs` models selected destination-policy decisions from injected fixture values; it does not perform DNS resolution or network I/O and is not a production security control.
- `fixture-demo.mjs` prints explicitly labelled fixture output.

The fixture provider does not capture a page, produce a screenshot, read a DOM, or measure computed CSS. Its measurements are example data used only to test the contract. The request timeout is validated and passed to adapters, but the runner does not enforce elapsed time. The result validator's URL checks are syntactic; they do not resolve DNS or prevent SSRF. No provider adapter or egress-control layer is implemented in this checkpoint.

The policy fixture model uses a deliberately limited IPv4/IPv6 range list and injected DNS/peer values. It is not an authoritative or complete address registry, does not verify a socket peer, and does not prevent DNS rebinding outside the test model. Passing these tests is not evidence that any browser provider, proxy, firewall, or production scanner is SSRF-safe.

## Run the local checks

From the repository root:

```powershell
node --test --test-isolation=none tools/browser-poc/test/*.test.mjs
node --check tools/browser-poc/src/ssrf-policy-fixture-model.mjs
node tools/browser-poc/src/fixture-demo.mjs
```

The PoC uses only Node.js built-in modules and has no package install step.

## Live provider work required to continue

A live adapter must use a provider-managed Chromium session, capture a real PNG and bounded DOM/computed-style observations, and apply the same request/result contract. It must not launch a local browser. Provider-specific session creation and network enforcement must stay behind the adapter. Do not enable live navigation until the provider's destination controls pass the Phase 1 SSRF fixtures for redirects, DNS rebinding, private/reserved addresses, and subresources. A credential is required for either candidate; paid use requires separate explicit approval.

## Rollback

This PoC has no database, external service, or persistent runtime state. Remove `tools/browser-poc/` and revert the associated Phase 1 status and changelog changes to roll it back.
