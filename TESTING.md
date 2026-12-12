# FORMIQ verification plan

This file records verification requirements and the latest local evidence. An unrun check is never reported as passed.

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

For application phases, use the project's Pest/PHPUnit checks, PHP lint, Pint, route and policy checks, responsive/RTL review, and production Vite build as applicable. Report commands and actual results in the phase report. Do not count an unrun check as evidence.

## Latest local verification - 2026-12-12

### Phase 12 local verification and deployment preparation

| Command / check | Result |
|---|---|
| `composer validate --no-check-publish` | PASS |
| `composer check-platform-reqs` | PASS - workstation PHP 8.5.6 and locked package requirements |
| `composer ci:check` | PASS - Pint; full-project PHPStan 0 errors; Pest 165 tests / 1364 assertions |
| `node --test --test-isolation=none tests/javascript/*.test.mjs` | PASS - 28 tests / 0 failures |
| `php -l` across app/bootstrap/config/database/routes/tests/public and `artisan` | PASS - 191 files |
| `php artisan route:list --except-vendor --json` | PASS - 101 routes |
| Route, event, and Blade cache build/clear rehearsal | PASS; all local caches cleared afterward |
| `php artisan db:show` and `php artisan migrate:status` | PASS - local MySQL 8.4.3, `formiq`, 43 tables, all 32 migrations `Ran`; read-only |
| `npm.cmd run build` | PASS - Vite production build; 759.6 KB app CSS (87.7 KB gzip), 146.0 KB app JS (42.7 KB gzip) |
| Responsive/RTL visual browser review and page-performance audit | NOT RUN - launching local Chrome failed with Windows `Access is denied`; asset sizes are build evidence, not a page-performance score |
| Hostinger plan, production runtime, cron, private storage, backup/restore, and production health checks | NOT RUN - account and production access are unavailable and remain gated |

The Laravel CI workflow now uses PHP 8.4 to match the repository's `^8.4` platform requirement; PHPStan uses an explicit 1G analysis limit after the local 128M process crashed before analysis. The example environment now defaults to Laravel's database queue. These changes do not modify the local ignored `.env`, run a migration, write MySQL data, or deploy. Local Pest uses SQLite `:memory:`. Phase 12 remains IN_PROGRESS; see ADR-0033, `DEPLOYMENT.md`, and `docs/runbooks/hostinger-deployment.md`.

### Phase 6 component states, variants, and export compatibility

| Command / check | Result |
|---|---|
| `php artisan test --compact` | PASS - 165 tests / 1364 assertions |
| `php artisan test --compact tests/Feature/DesignSystemAuthoringTest.php tests/Feature/DesignSystemPackageTest.php` | PASS - 38 tests / 427 assertions |
| `node --test --test-isolation=none tests/javascript/*.test.mjs` | PASS - 28 tests / 0 failures |
| Scoped PHPStan for the changed Studio actions/editor/registry | PASS - 0 errors |
| Pint on changed PHP files | PASS |
| PHP syntax on changed application and feature-test files | PASS |
| `php artisan view:cache` and `php artisan view:clear` | PASS |
| `npm.cmd run build` | PASS - Vite production build |
| Studio visual/responsive/keyboard/screen-reader browser review | NOT RUN - no browser evidence was produced |

The tests use SQLite `:memory:`. Component variants use existing configuration JSON; this increment ran no migration and made no MySQL write. Existing rows and snapshots without a variant use registered defaults. Production databases, scanning/providers, payments, and deployment were not accessed. See ADR-0032 and `docs/handover/2026-12-12-phase-6-component-states-and-variants.md`.
