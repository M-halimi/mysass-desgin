# Handover: local MySQL 1045 resolution

**Date:** 2026-12-08  
**Status:** Local connection VERIFIED by read-only checks; production database NOT_VERIFIED.  
**Database:** MySQL 8.4.3, local `formiq` database, `127.0.0.1:3306`.

## What failed

The login request tried to find a user by email, but Laravel could not authenticate to MySQL first. SQLSTATE `HY000` / driver error `1045` is returned by MySQL when the supplied account authentication or host access is rejected. The earlier workstation state had `DB_PASSWORD` empty for the local `formiq` account. `php artisan config:clear` removes Laravel's cached configuration; it cannot make an invalid MySQL password or account grant valid by itself.

The local-only MySQL account/password configuration was later repaired. No registration code change was needed to fix the 1045 connection error. Credentials remain only in the ignored workstation `.env`; do not commit or paste them into chat.

## Verified current state

- The original read-only check reported 20 tables and 16 migrations. After the authorized Phase 5 migration, current read-only checks report 21 tables and all 17 migrations as `Ran`, with 2 user rows and no report rows.
- During final review, the Laragon MySQL 8.4.3 process was stopped and port 3306 refused connections. The exact Laragon binary was restarted with its existing config and data directory; read-only checks then succeeded. The separate MySQL80 8.0 service was not started.
- `php artisan route:list --path=register` lists GET and POST routes; `php artisan route:list --path=login` lists GET and POST routes.
- Earlier rollback-isolated MySQL registration/login, workspace, project, and preference smoke checks passed; see `PROJECT_STATUS.md` and `TESTING.md`.
- This verification session did not write to the local MySQL database, create an account, change credentials, or execute a migration.

## If 1045 returns on this workstation

1. Keep `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=formiq`, and `DB_USERNAME=formiq` in the ignored local `.env`; set `DB_PASSWORD` to the valid local password without sharing it.
2. Run `php artisan config:clear` after changing local connection settings.
3. Run `php artisan db:show --counts`, then `php artisan migrate:status`. If 1045 persists, the configured password or MySQL account host grant still does not match the running local server; check the existing account in the local MySQL administration tool rather than guessing passwords or starting a second server on port 3306.
4. Once the connection works, use `/register` to create a new account or `/login` for an existing one. If an email is already registered, use the login/password-reset flow instead of creating a duplicate. Email verification is enabled; with `MAIL_MAILER=log`, check the local Laravel log for the verification link.

If MySQL returns connection-refused error 2002, check that the Laragon MySQL 8.4.3 process is running. Do not start the separate MySQL80 8.0 service on the same port.

Current Laravel configuration guidance: cached configuration prevents `.env` from being loaded until cleared with `php artisan config:clear`; see [Laravel configuration documentation](https://github.com/laravel/docs/blob/13.x/configuration.md).

## Boundaries and rollback

This evidence covers only the developer's local database. Production credentials/schema remain unverified. No code or database rollback is required for this read-only verification. Never run `migrate:fresh`, `db:wipe`, or a schema rollback against a database that may contain user data.
