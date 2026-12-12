# Handover: restore MySQL development preference

**Date:** 2026-12-08

**Status:** BLOCKED — the workspace is configured for MySQL, but MySQL-backed registration cannot be verified yet.

**Historical snapshot:** The credential blocker below was later resolved. Current local connection and migration checks are recorded in [the MySQL 1045 resolution handover](2026-12-08-mysql-1045-resolution.md); retain the original details below as troubleshooting history.

## User direction

The user clarified that they want to use MySQL rather than the SQLite troubleshooting fallback.

## Current configuration and findings

- Restored the ignored workstation `.env` to `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=formiq`, and `DB_USERNAME=formiq`. `DB_PASSWORD` is empty; no password was guessed or exposed.
- Windows reports service `MySQL80` as `Stopped` with automatic startup configured. This is separate from the active listener: `netstat` showed PID 18048, `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe`, listening on `0.0.0.0:3306`.
- Starting the separate `MySQL80` service failed with `Cannot open MySQL80 service`, including an elevated attempt. It is not needed while the Laragon MySQL 8.4 process owns port 3306; do not start another server on that port.
- `php artisan migrate:status` reaches a MySQL server but fails with SQLSTATE 1045 (access denied for user `formiq`). `.env` has an empty `DB_PASSWORD`; no MySQL migration was run.
- MySQL 8.0 and Laragon MySQL 8.4 files are both present. The active server is the Laragon 8.4 process, not the stopped Windows service.
- The previously created ignored SQLite file is preserved; it is not the active database connection. Registration tests passed against SQLite only and do not establish MySQL readiness.

## Required next step

Configure the correct password and grants for the `formiq` account in the local `.env` for the active Laragon MySQL instance, and confirm that `formiq` is the intended database. Then verify the connection and inspect migration status before running `php artisan migrate`.

## Rollback and data boundary

- To restore the prior SQLite fallback, set `DB_CONNECTION=sqlite` and `DB_DATABASE` to the existing local `database/database.sqlite` file. This does not transfer SQLite accounts to MySQL.
- No MySQL data was changed. Do not run `migrate:fresh` unless dropping every table in the confirmed target database is explicitly intended.
- After MySQL is available, verify registration and email verification against it; the local mailer still logs messages rather than delivering email.
