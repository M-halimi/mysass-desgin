# FORMIQ verification plan

No application code exists yet. This file defines evidence required by implementation phases; it does not report tests as passed.

## Phase 1 browser proof of concept

- Compare candidates using dated official provider documentation. Label each finding as documented, locally verified, or externally verified; documentation does not count as a live capture or SSRF test.
- The isolated contract harness can be checked with `node --test --test-isolation=none tools/browser-poc/test/*.test.mjs`; fixture output is not browser evidence.
- Use controlled local fixtures for redirects, redirect loops, private-address targets, DNS changes, blocked subresources, and resource-heavy pages.
- Use only authorized public pages for external capture. Record the exact URL, time, viewport, provider, provider request ID, duration, limits, and result digest.
- Capture desktop and mobile screenshots and compare output repeatability.
- Validate that extracted DOM and computed CSS correspond to observed rendered content; distinguish direct measurements from inference.
- Verify outbound policy at navigation, redirect, DNS/connect, and subresource layers. A browser request-interception check alone is insufficient.
- Record timeout and failure behavior without retry amplification.
- Do not spend funds or call paid APIs without the user's explicit approval and credentials.

## Application phases

When application code is approved, use the project's Pest/PHPUnit checks, PHP lint, Pint, route and policy checks, manual responsive review, and production Vite build as applicable. Report commands and actual results in the phase report. Do not count an unrun check as evidence.
