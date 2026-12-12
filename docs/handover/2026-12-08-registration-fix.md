# Handover: local registration fix

**Date:** 2026-12-08

**Status:** VERIFIED on the local SQLite fallback; local MySQL remains BLOCKED.

**Superseded for current database selection:** this records the temporary SQLite workaround. The user subsequently selected MySQL; see [the MySQL preference handover](2026-12-08-mysql-preference.md) for the current `.env` and connection blocker.

**Later resolution:** the local MySQL credential blocker was subsequently fixed. See [the current MySQL 1045 resolution handover](2026-12-08-mysql-1045-resolution.md); the historical SQLite workaround below is not the current database selection.

## Finding

- Fortify registration was enabled in `config/fortify.php`; `GET /register` and `POST /register` were present, and the registration form linked from login.
- The workstation `.env` selected MySQL with an empty `DB_PASSWORD`. The migration status request failed with SQLSTATE 1045 (access denied for user `formiq`); a TCP listener check reported no listener on port 3306. The `users` table had not been migrated on a reachable database.
- Registration could not persist a new user without a working database connection and the starter authentication schema.

## Fix and evidence

- Changed only the ignored workstation `.env` to use `database/database.sqlite`; created the new local SQLite file and applied the existing four Laravel starter migrations. No FORMIQ product schema or MySQL database was changed.
- Added `database/*.sqlite` to `.gitignore` so local user data is not committed.
- `php artisan migrate` completed all four migrations; `php artisan migrate:status` reports each as `Ran`.
- `php artisan route:list --path=register` lists GET and POST registration routes.
- `php artisan test tests/Feature/Auth/RegistrationTest.php` passed: 2 tests, 5 assertions against the default in-memory database and again against a disposable copy of the local file-backed SQLite database. The disposable copy was removed after the check.
- `git diff --check` passed.

## User impact and limits

- Open `/register` locally to create an account. The registration test confirms the handler creates/authenticates a user against SQLite.
- Email verification is enabled. With `MAIL_MAILER=log`, Laravel writes verification messages to `storage/logs/laravel.log` instead of sending them; follow the link in that message before opening the verified dashboard.
- Accounts saved in this local SQLite file do not transfer to MySQL automatically. Local MySQL, production database behavior, and outbound email delivery remain unverified.

## Rollback

- To return this workstation to MySQL, set `DB_CONNECTION=mysql`, restore `DB_DATABASE=formiq`, provide the valid local credentials, confirm the server is reachable, then run `php artisan migrate` against the intended database. Do not use `migrate:fresh` on a database containing data.
- Keep `database/database.sqlite` if it contains local accounts; removing the file deletes those accounts. The `.gitignore` safeguard can remain in place.

## Scope

This follow-up unblocks the starter-kit account flow included with the approved foundation. It does not implement Phase 3 workspace membership, roles, invitations, policies, or tenant scoping.
