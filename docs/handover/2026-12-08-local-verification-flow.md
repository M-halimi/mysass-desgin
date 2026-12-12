# Handover: local email verification flow

**Date:** 2026-12-08  
**Status:** IN_PROGRESS pending manual browser review  
**Phase/task:** Phase 3 task 3.1 follow-up  
**User issue:** Registration stopped at the email-verification screen because local mail is logged rather than delivered.

## Change

- Local verification notice explains that no email is sent in development and provides a **Verify this account locally** link.
- The link is a temporary signed URL for the currently authenticated user's own ID and email hash. It uses Fortify's existing authenticated, signed, throttled `verification.verify` route; successful verification follows the configured `/dashboard` destination.
- The affordance is rendered only when `APP_ENV=local`. Production verification behavior is unchanged. The button and notice have English, French, and Arabic copy.
- `npm.cmd run build` passed to compile the localization update. No database migration, database write, mail setting, email provider, or dependency was added.

## Affected files and risks

- `resources/views/pages/auth/verify-email.blade.php`: local-only notice and signed link.
- `resources/js/formiq-copy.js`: EN/FR/AR copy.
- `PROJECT_STATUS.md`, `TASKS.md`, `TESTING.md`, `KNOWN_ISSUES.md`, `CHANGELOG.md`, and ADR-0004: status, scope, and evidence.
- Risk is limited to incorrect URL generation or environment mismatch. The URL expires using `auth.verification.expire` (60-minute fallback), and Fortify validates the signed URL and authenticated user's account.

## Remaining work

No automated tests, `php artisan view:cache`, or browser verification flow was run. Manually register a fresh local user, click the local verification button, confirm redirect to `/dashboard`, and verify the action is absent outside `APP_ENV=local` before marking this follow-up VERIFIED.

## Rollback

Remove the local-only conditional/link from the verification view and its three locale keys. Remove the follow-up status from the tracking documents and this handover. No data or service rollback is required.
