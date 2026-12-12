# Handover: local MySQL connection

**Date:** 2026-12-08

**Status:** BLOCKED — the workstation database cannot be reached with the current local settings.

**Historical snapshot:** This describes the earlier failed connection attempt. It is superseded by [the MySQL 1045 resolution handover](2026-12-08-mysql-1045-resolution.md), which records the repaired local credentials and current read-only connection checks. The findings below are retained as history.

## Findings

- The workspace .env selects MySQL at 127.0.0.1:3306, database formiq, user formiq, with DB_PASSWORD empty. No Laravel config cache is present.
- The Windows MySQL80 service is stopped. TCP port 3306 has no listener. Starting the service returned “Cannot open MySQL80 service” from both normal and escalated attempts. Two observed Laragon mysqld processes have no TCP listener.
- No password was guessed, .env file changed, database created, or migration run by this troubleshooting session.
- The failed migrate:fresh attempt did not reach db:wipe: Laravel's preflight migration-repository check failed on the connection before the wipe branch, then migrate failed on the same connection.

## Required to continue

Start the intended local MySQL instance (Laragon or the Windows service) with permission to control it, confirm it listens on 127.0.0.1:3306, and set the valid local password for the formiq database user in the workspace .env. After confirming the target database, use php artisan migrate. Do not use migrate:fresh unless all tables may be dropped.

No application code change is needed to fix this credential/service issue. After access is restored, verify the connection and migration status before attempting database-backed authentication.
