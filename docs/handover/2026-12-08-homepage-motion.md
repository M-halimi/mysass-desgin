# Handover: homepage motion polish

**Date:** 2026-12-08  
**Status:** IN_PROGRESS pending responsive browser review  
**Phase/task:** Phase 2 task 2.8 follow-up  
**Approval:** User requested more aligned, lively motion for cards and icons on the local website.

## Implemented

- The public hero workspace illustration floats gently.
- Capability, workflow, and library cards reveal once in a staggered sequence as they enter the viewport.
- Fine-pointer hover lifts cards, nudges capability icons, and gently zooms library preview art.
- The analysis icon has a restrained motion cue. Reduced-motion users keep all reveal content visible and do not receive the animation.
- Motion uses existing CSS plus the browser-native `IntersectionObserver`; no package, server, database, external asset, or service was added.

## Affected files and impact

- `resources/views/welcome.blade.php`: motion hooks on homepage cards.
- `resources/css/app.css`: float, reveal, hover, and reduced-motion rules.
- `resources/js/formiq-ui.js`: observes and reveals homepage cards once.
- Status/evidence updates: `PROJECT_STATUS.md`, `TASKS.md`, `TESTING.md`, `KNOWN_ISSUES.md`, `CHANGELOG.md`, `docs/phases/phase-2-ui-refinement.md`, and ADR-0006.
- No database or persisted-data impact. Runtime work is limited to a one-time observer per card, disconnected from each target after reveal. Main risks are missed CSS/browser interactions, layout clipping, or animation preference regressions on small screens and RTL layouts.

## Remaining work

`npm.cmd run build` passed and rebuilt the production assets. No automated test or browser review has been run for this follow-up. Review staggered reveals, pointer hover, RTL, narrow viewports, content visibility when JavaScript/IntersectionObserver is unavailable, and `prefers-reduced-motion`. Do not mark the follow-up VERIFIED until that evidence exists. The original task's prior verification remains recorded separately.

## Rollback

Remove the `data-motion-reveal` hooks from the homepage, the motion rules/keyframes in `resources/css/app.css`, and the observer block at the end of `resources/js/formiq-ui.js`. Remove this follow-up note from the task/status/testing/changelog/known-issues/phase/ADR records. No data or service rollback is needed.
