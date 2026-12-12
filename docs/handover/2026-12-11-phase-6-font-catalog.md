# Handover: Phase 6 DS-04 font catalog

**Date:** 2026-12-11  
**Status:** IMPLEMENTED; automated local checks passed; browser review pending  
**Branch:** `phase/1-browser-provider-poc`

## Completed

- Added a local allow-list for bundled Noto Sans Variable and Noto Sans Arabic Variable, system UI, serif, and monospace stacks.
- New font selections use the bundled CSS family names. The two previously saved Noto stack forms remain accepted and are mapped only during preview/package CSS generation. Stored token data and snapshots are preserved.
- Added English, French, and Arabic picker/license copy and OFL notices. Deterministic ZIPs reference font names but do not contain font binaries.
- Added PHP and JavaScript regression coverage for supported values, legacy mapping, package CSS behavior, stored-value preservation, and localized license references.

## Verification

- `php artisan test --compact`: PASS, 154 tests / 1216 assertions.
- `php artisan test --compact tests/Feature/DesignSystemAuthoringTest.php tests/Feature/DesignSystemPackageTest.php`: PASS, 31 tests / 331 assertions.
- Scoped PHPStan for the changed Studio/font/package PHP files: PASS, 0 errors.
- `node --test --test-isolation=none tests/javascript/*.test.mjs`: PASS, 20 tests.
- `vendor/bin/pint --test`: PASS.
- PHP syntax check over app/bootstrap/config/database/routes/tests: PASS, 186 non-vendor PHP files.
- `php artisan view:cache` / `php artisan view:clear`: PASS.
- `php artisan route:list --name=studio --except-vendor`: PASS, 12 routes.
- `npm.cmd run build`: PASS.
- `php artisan db:show --counts` and `php artisan migrate:status`: PASS, read-only local MySQL 8.4.3, 43 tables, 31 migrations `Ran`.
- Studio responsive, keyboard, screen-reader, and visual review: NOT RUN. Automated checks do not establish browser behavior.

## Boundaries and risks

No migration, MySQL write, dependency, remote font provider, paid service, or production operation was added. The export package does not distribute font binaries, so downstream consumers need the named font available or a suitable system fallback. Keep unknown CSS font values rejected and preserve the old token values during future migrations or imports.

## Next work

Continue Phase 6 in dependency order. Studio browser review, broader responsive rendering, DS-07 per-component motion/custom dimensions, additional DS-09 export targets, and DS-10 security/accessibility/performance validation remain open. Then perform Phase 12 verification and deployment preparation without deploying. Phase 1 live scanner work remains blocked by the SSRF/egress gate; live payment, paid-service, and production database restrictions remain unchanged.

## References

- [ADR-0027](../decisions/ADR-0027-studio-font-catalog-and-licensing.md)
- [Phase 6 Studio report](../phases/phase-6-design-studio.md)
- [Verification record](../../TESTING.md)
