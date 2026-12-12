# Hostinger deployment runbook (draft)

**Status:** IN_PROGRESS; preparation only. This document does not authorize a production deployment, production database access, or production configuration changes.

**Target:** Laravel 13 / Livewire 4 / MySQL application. `composer.json` requires PHP `^8.4`. Node.js builds frontend assets locally or in CI; Node is not a production service.

## Readiness gates

Do not schedule a release until the owner has checked the exact Hostinger account and plan and separately approved production operations. Hostinger currently documents Laravel auto-installer support for Laravel 12.x; that is not proof that this Laravel 13 project is supported by the installer or by a particular plan. Verify the HTTP PHP runtime and SSH/cron CLI PHP runtime independently.

Required checks:

- PHP `^8.4` for HTTP and CLI. Run `composer check-platform-reqs` against the release and independently confirm `pdo_mysql` for the configured database and `zip`/ZipArchive for Design Studio package exports. Check the actual plan's extension availability and resource limits; do not assume workstation extensions exist on hosting.
- SSH and Composer 2, or an approved CI-built release artifact; enough disk, inode, memory, CPU, and process quota for install/build/runtime needs.
- A safe document root pointing at Laravel's `public/` directory. Keep `.env`, `vendor/`, source, `storage/`, and `bootstrap/` outside `public_html`. If the plan cannot provide that layout, stop.
- A MySQL version and connection limit compatible with the application; utf8mb4; secure credentials; a verified backup and restore path; and written approval for any production schema change.
- HTTPS, a trusted mail transport for account verification/invitations, private storage with known quota/backups, and a tested cron command with visible output.
- The exact schedule timezone and limits. Hostinger documents cron scheduling in UTC+0; convert business schedules deliberately and inspect the current plan UI.

The production environment must set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, the HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, and an approved mail transport. `SESSION_ENCRYPT=true` is recommended after validation. Keep credentials out of Git, command arguments, tickets, and logs. The app's local defaults are not a production profile.

The example environment now selects `QUEUE_CONNECTION=database`; required queue tables are in the migrations. The default `local` disk and the `marketplace_packages` disk store files below `storage/app/private`. Never publish or symlink the private package disk into `public/`.

## Release preparation (local or CI only)

Run from a clean release checkout after the target branch and dependencies have been reviewed:

```sh
composer validate --no-check-publish
composer check-platform-reqs
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan test --env=testing
```

Record the commit SHA, lockfile hashes, build output, test results, and artifact checksum. Store `.env` and persistent `storage/` separately from versioned release files. Do not include local `.env`, logs, cache files, uploaded packages, database exports, or user data in the release artifact.

## Production sequence after separate approval

1. Confirm an approved maintenance window and tested backup/restore. Record current release, database migration status, and rollback target.
2. Upload or build a versioned release outside the web root. Keep the current release and persistent `storage/` intact.
3. Install dependencies and compiled assets. Configure the production environment through the approved secret mechanism; do not copy the developer's `.env`.
4. Review each pending migration and its forward/rollback behavior. Any production migration needs separate explicit approval and a tested backup. Never use `migrate:fresh`, `db:wipe`, or automatic schema rollback on retained data.
5. Point the domain document root at the release's `public/` directory. Confirm requests cannot retrieve `.env`, source, `vendor/`, private packages, or logs.
6. Once environment values and paths are correct, warm Laravel's production caches (`php artisan optimize`) and verify that application config reads values through config files, not direct `env()` calls.
7. Configure HTTPS, secure cookies, email delivery, log retention, private storage permissions, and database-backed queues. Test registration and verification with a test account and approved mail transport.
8. Configure the scheduler in Hostinger's Cron Jobs UI using a **Custom** command when shell command syntax is needed. Use the exact CLI PHP and absolute release path; run `artisan schedule:run` once per minute in UTC. Inspect the job output rather than suppressing it. Hostinger notes that PHP-type and Custom cron entries handle commands differently.
9. Configure background work only after job types, timeouts, retry-after values, and plan quotas are known. Prefer a supervised worker if the plan provides one. If using bounded cron work, test `queue:work --stop-when-empty --max-time=<bounded-seconds>` with `withoutOverlapping`; ensure one invocation cannot exhaust the plan or overlap the next tick. Do not use `--force` to bypass maintenance mode by default.
10. Run approved health checks for sign-in, registration/email verification, workspace authorization, private downloads, scheduler output, logs, disk space, and queue behavior. Do not perform external website scans or live payment tests as part of this runbook.

The runbook does not include or execute `php artisan migrate --force`; production schema changes are outside current authorization. A future release operator must obtain explicit approval before running any production migration or modifying production data.

## Rollback

- If the new release fails before a schema change, switch the document root/symlink back to the prior release and clear only the new release's compiled caches as needed.
- Preserve the database, uploads, private packages, logs required for incident review, and existing `.env`. Do not roll back migrations automatically.
- If an approved additive migration has run, use the pre-reviewed compatibility plan: prefer a code rollback that remains compatible with the expanded schema. A reverse migration that deletes or rewrites user data requires a fresh backup, data review, and separate approval.
- Verify the restored release with the same health checks and record the failure and recovery.

## References

- [Hostinger framework support](https://www.hostinger.com/support/which-programming-languages-and-frameworks-are-supported-at-hostinger/)
- [Hostinger cron setup and UTC scheduling](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/)
- [Hostinger cron troubleshooting and command limitations](https://www.hostinger.com/support/1583514-troubleshooting-cron-jobs-at-hostinger/)
- [Hostinger Composer support](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/)
- [Laravel 13 deployment](https://laravel.com/docs/13.x/deployment), [queues](https://laravel.com/docs/13.x/queues), and [scheduler](https://laravel.com/docs/13.x/scheduling)

## Current verification boundary

Local CI, tests, route/cache checks, and asset compilation passed. No Hostinger account or production environment was accessed. Browser, visual RTL, real plan-limit, cron, backup/restore, mail delivery, and production health checks have not been performed.
