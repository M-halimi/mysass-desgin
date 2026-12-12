# ADR-0033: Phase 12 verification and Hostinger preparation

- **Date:** 2026-12-12
- **Status:** Accepted for local verification and documentation only; production execution remains unauthorized
- **Decision owners:** FORMIQ project owner
- **Related:** ADR-0004, Phase 12 tasks 12.1-12.2

## Context

The GitHub Actions workflow requested PHP 8.3 while the application declares PHP `^8.4`. The repository-wide PHPStan command inherited a 128M memory limit and crashed before analysis. Once run with 1G, it identified real validation and type declaration problems in project URLs and workspace membership/invitation flows. The `.env.example` also selected synchronous queues despite the approved database-queue architecture. The Hostinger account and production environment are unavailable.

## Decision

- Run CI on PHP 8.4, the minimum version declared by the application, and use PHPStan's explicit 1G analysis limit.
- Fix the reported type and validation causes directly; do not suppress them or create a PHPStan baseline.
- Make the example queue driver `database`; keep the local ignored `.env` and SQLite test environment unchanged.
- Prepare a conditional Hostinger runbook that requires plan-specific checks and separate approval before any production migration, data change, payment, provider, or deployment.

## Alternatives considered

- Lower the application's PHP constraint to match CI: rejected because it contradicts the declared Laravel/application floor.
- Ignore full-project PHPStan findings or add a baseline: rejected because owner-role and expiry types affect authorization and invitation behavior.
- Assume Hostinger supports the exact runtime based on generic framework support: rejected because the account and plan are not available, and its installer documentation currently references Laravel 12.x.
- Execute deployment steps to prove the runbook: rejected because production operations are outside the authorization.

## Consequences

- **Security/performance:** Project URL ports are bounded; workspace role and expiration comparisons are analyzed with accurate types; CI can finish analysis. This does not provide DNS resolution or SSRF protection, and project registration still makes no network requests. Asset-size evidence is recorded but no page-performance result is claimed.
- **Costs/dependencies:** No new dependency or paid service. PHPStan memory use is higher during CI only.
- **Affected modules:** CI, Composer static-analysis script, local example environment, project URL normalization, workspace invitation/team/account lifecycle types, token-layer migration metadata, and deployment documentation.
- **Database/migration:** No migration or database write in this decision. Existing MySQL rows and production schema remain untouched.
- **Replacement:** Revisit PHP/runtime and cron choices only after checking the selected host's actual CLI/web runtimes, limits, and private document-root layout.

## Rollback

Revert the listed code/config/docs changes together by module. Restore the prior `.env.example` only if the approved queue architecture changes; the developer's ignored `.env` was not modified. No database rollback is required.
