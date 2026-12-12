# FORMIQ deployment and infrastructure feasibility

**Assessment date:** 12 December 2026. The exact Hostinger account/plan is not available in this workspace, so this remains a conditional feasibility assessment.

**Latest local verification (2026-12-12):** The local Laragon MySQL 8.4.3 instance at `127.0.0.1:3306` hosts the `formiq` schema with 32 applied migrations and 43 tables. Recent Studio work used SQLite `:memory:` and made no MySQL writes. Phase 12 ran the Composer CI checks, 28 JavaScript tests, the Vite build, route/cache rehearsals, and static type analysis locally. The `marketplace_packages` disk is rooted under `storage/app/private`, outside Laravel's public assets directory. Production storage permissions, quota, backups, Hostinger plan support, and deployment behavior remain unverified. No production database, payment gateway, hosting account, or deployment was accessed.

## Repository and local environment inspection

| Check | Observed |
|---|---|
| Workspace | `D:\Mysass-system-ds` contains the approved Laravel 13 / Livewire 4 foundation, Composer/npm locks, Vite config, and artisan entry point. |
| Git | Repository established; baseline commit `50a8a58` is tagged `phase-0-baseline` on branch `phase/1-browser-provider-poc`. |
| PHP CLI | 8.5.6 (Windows); satisfies the application's `^8.4` platform requirement. Exact Hostinger HTTP and CLI versions remain unverified. |
| PHP extensions | cURL, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PDO, pdo_mysql, session, tokenizer, XML, zip, intl, and gd are present. |
| Composer | 2.9.7. |
| JavaScript tooling | Node 24.15.0 and npm 11.12.1. PowerShell's npm.ps1 shim is blocked by execution policy; npm.cmd runs. |
| MySQL client/server | No mysql or mariadb CLI was found. PDO MySQL connects to local MySQL 8.4.3 at `127.0.0.1:3306`; read-only checks show 43 tables and all 32 migrations `Ran`. This does not verify any production server. |
| Environment files | `.env.example` is tracked; a local ignored `.env` was created for preview. Secret values were not recorded here. |
| Build/test status | `composer ci:check` passed with 165 Pest tests / 1364 assertions, Pint, and full-project PHPStan (0 errors); Composer validation passed; 28 Node tests, Vite production build, route/cache rehearsals, and the Phase 6 focused checks passed on 2026-12-12. The browser review is still outstanding. See `TESTING.md` and the Phase 12 report. |

## Runtime and dependency verification

Versions below are the resolved local lockfile entries or workstation versions recorded on 2026-12-12. Refresh official support information before a release; the exact Hostinger runtime is not known.

| Dependency | Version observed | Decision |
|---|---:|---|
| Laravel | 13.45.0 locked | Use the 13.x series. The application constraint starts at PHP 8.4. |
| PHP | 8.5.6 on this workstation | Keep the repository's `^8.4` requirement. Verify the exact HTTP and CLI runtime and support period with the selected host before a release. |
| Livewire | 4.4.12 locked | It bundles Alpine, so do not add a separate Alpine runtime. |
| Alpine.js | Supplied by Livewire; not independently installed | Use Livewire's Alpine instance for local interactions. |
| Tailwind CSS | 4.3.5 locked | Use Tailwind 4's CSS-first theme and first-party Vite integration. |
| Vite | 8.3.8 locked | Used only for local dependency tooling and compiled assets; Node is not a production service. |
| Pest / Pint | 5.4.0 / 1.32.3 locked | Current PHP lint and formatting checks passed; production-host behavior is not tested. |
| Laravel AI SDK | v1.0 is stable | Defer installation until AI Fix Studio; verify provider and structured-output requirements then. |

## Hostinger shared-hosting feasibility

The requested split is feasible in principle for the Laravel web application at low initial volume: PHP + MySQL serve web requests; Node compiles assets before deployment; database-backed queues and cron handle bounded work; the browser and AI run as external APIs. It is conditional on the actual plan.

The application has been built and exercised locally. No Hostinger plan, production PHP runtime, cron, queue worker, backup/restore process, or deployment procedure has been verified. Pest uses in-memory SQLite; a separate local MySQL 8.4.3 connection has been checked read-only. No production schema migration or deployment was run.

Hostinger's current support article describes its Laravel auto-installer as supporting Laravel 12.x; this does not establish compatibility with FORMIQ's Laravel 13 application. The exact plan, PHP version, document-root controls, SSH/Composer access, cron behavior, and limits must be verified in the owner's account before any deployment decision. The repository's `composer.json` requires PHP `^8.4`; verify both HTTP and cron/SSH CLI use a compatible version.

Before deployment, confirm all of these in hPanel/support:

1. PHP 8.4 or 8.5 is available for both HTTP and cron CLI; required extensions include PDO MySQL, cURL, DOM, fileinfo, mbstring, OpenSSL, tokenizer, XML, and ZipArchive (used by the Design Studio package exporter).
2. Composer and SSH are available for dependency installation/deployment, or dependencies can be built in CI and uploaded safely.
3. MySQL database version, connection count, storage quota, backup behavior, and utf8mb4 support meet Laravel's documented database requirements.
4. The web root can point to Laravel public/. If not, the application, vendor/, .env, and storage/ must remain outside public_html, with only the public entry point and compiled assets exposed. If neither safe arrangement is supported, do not deploy the app on that plan.
5. Cron supports a one-minute scheduler tick, bounded PHP CLI execution, and the required Artisan command. Hostinger documents that Cron Jobs use UTC+0 and that command handling differs between PHP and Custom jobs; verify the plan UI and test output before relying on it. Check maximum execution time, memory, process quotas, and whether overlapping tasks can be prevented.
6. Outbound HTTPS to the selected browser, mail, AI, storage, and payment APIs works and has no restrictive firewall/rate limit.
7. Private files can be kept outside the public web root; storage capacity, backups, restore, inode limits, and retention are known.
8. The plan's real CPU/RAM/process limits support the expected PHP request and queue workload.

Use Laravel's database queue. Do not assume a persistent worker is available: confirm the exact plan. If only cron is available, schedule bounded work and prevent overlaps; jobs must be idempotent, retryable, timeout-bounded, and safe to resume. Laravel documents `queue:work --stop-when-empty` and `--max-time` for bounded worker runs; tune and verify a concrete command against the plan before enabling it. Do not force jobs through maintenance mode. Browser execution and image comparison do not run on the Hostinger PHP process. If the plan cannot meet safe document-root, cron, private-storage, or runtime requirements, do not deploy on that plan; do not make a VPS a hidden requirement.

## External service contracts

| Service | Need | MVP handling |
|---|---|---|
| Browser automation | Isolated rendered-page capture, computed styles, DOM geometry, and screenshots with enforced egress controls | Mandatory provider adapter; no vendor selected until the SSRF proof of concept passes. |
| AI | Structured, schema-validated recommendations grounded in selected audit evidence | Optional until AI Fix Studio. Use Laravel AI SDK behind an adapter, strict token/cost caps, retries, and usage ledger. |
| Object storage | Private screenshots, report assets, and authorized package archives | Marketplace packages currently use a private local Laravel disk under `storage/app/private`; verify production write permissions, quota, and backup/restore coverage. An S3-compatible private bucket remains an alternative if local storage constraints require it. |
| Transactional email | Verification, invitation, report, purchase, and security notifications | Use a verified SMTP/API provider; confirm delivery, limits, data terms, and pricing. |
| Payment | Manual invoice/bank transfer verification first; adapter boundary for later gateways | Do not integrate a live provider until Moroccan merchant eligibility, settlement, fees, refund flows, and legal obligations are verified. |

## Historical cost model for an early MVP (researched 2026-12-07; not reverified)

The following price examples are a dated research snapshot, not current quotes, provider selections, or a budget. Recheck vendor pricing, region, retention, and eligibility before any purchase or activation; no paid service is authorized here.

These are service-side reference estimates, not a total bill. They exclude the unknown Hostinger renewal price, domain, email, tax, payment fees, support, and any provider contract. Usage assumptions: 100 scans/month, up to 5 pages/scan, desktop/tablet/mobile captures, 1-2 browser minutes per page/viewport, 90-day screenshot retention, and 100 AI recommendations/month with 5,000 input and 1,000 output tokens each.

| Cost area | Estimate under those assumptions | Notes |
|---|---:|---|
| Browser API candidate A | Cloudflare Browser Rendering: 10 browser-hours included/month on Workers Paid, then $0.09/hour; 25-50 hours would mean about $1.35-$3.60 overage plus the Workers Paid base plan and any concurrency overage. | Pricing only; egress/SSRF policy and capture fidelity still need proof. |
| Browser API candidate B | Browserbase Developer: $20/month includes 100 browser-hours; additional browser time is listed at $0.12/hour. | Pricing only; provider must pass the same SSRF, region, retention, DPA, and data-policy review. |
| Private screenshot storage | About 0-$1/month at the assumed volume if average compressed screenshots are 300 KB and retained 90 days; roughly 1.35 GB steady state. | Cloudflare R2 lists the first 10 GB-month and included standard request quotas as free, then $0.015/GB-month. Local private storage may have no separate line item but consumes Hostinger quota. |
| AI recommendations | About $0.41 for 100 generations at the assumed token volume using the current GPT-5.4 mini published text rates ($0.375/M input and $2.25/M output). | A price example, not a provider/model selection. Model rates change; calculate against actual usage and set a hard monthly budget. No AI call is required for deterministic audits. |
| Hostinger PHP/MySQL | Unknown incremental cost | Existing plan and renewal price were not available. No claim is made that the current plan satisfies Laravel 13. |
| Payments | No live payment cost in the first validation stage | Manual verification has staff time; gateway fees and merchant eligibility depend on the chosen provider. |

For the AI line, 100 generations at 5,000 input and 1,000 output tokens is 0.5 million input tokens and 0.1 million output tokens. Recalculate against the live model price before enabling usage.

If the assumed volume becomes too high, cap pages and viewports per plan, store only issue-evidence screenshots, shorten retention, and increase browser concurrency deliberately. Maintain per-workspace cost ledgers and platform-wide spend limits before allowing scans or AI requests.

## Operational defaults to decide during implementation

- Set a supported PHP constraint and lock dependencies; build optimized assets before deployment. Production serves only compiled Vite files and PHP.
- Use UTC in storage and localize presentation for workspace locale.
- Keep private disk/object bucket separate from public assets. Use access checks before returning a screenshot or ZIP.
- Scheduler cadence is one minute where the plan supports it; prevent overlapping ticks and keep individual invocations below the host execution limit.
- Browser and AI requests carry correlation IDs, timeouts, bounded retries, idempotency keys, usage units, and a safe failure status.
- Snapshot provider/model version, deterministic rule-set version, package version, and prices on the records that depend on them.

## Version references

- [Laravel 13 release support and PHP range](https://laravel.com/docs/13.x/releases)
- [Laravel 13.45.0 package metadata](https://packagist.org/packages/laravel/framework)
- [PHP supported versions](https://www.php.net/supported-versions.php) and [PHP releases](https://www.php.net/releases/)
- [Livewire 4.4.11 package metadata](https://packagist.org/packages/livewire/livewire) and [official releases](https://github.com/livewire/livewire/releases)
- [Livewire Alpine installation guidance](https://github.com/livewire/livewire/blob/4.x/docs/installation.md)
- [Tailwind CSS 4.3.5 package version](https://www.npmjs.com/package/tailwindcss) and [Vite installation](https://tailwindcss.com/docs/installation/using-vite)
- [Laravel AI SDK v1 announcement](https://laravel.com/blog/introducing-laravel-ai-sdk-v1) and [Laravel AI SDK docs](https://laravel.com/docs/ai-sdk)
- [Laravel database queues](https://laravel.com/docs/13.x/queues) and [scheduler](https://laravel.com/docs/13.x/scheduling)
- [Hostinger framework support](https://www.hostinger.com/support/which-programming-languages-and-frameworks-are-supported-at-hostinger/) and [cron setup](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/)
- [Hostinger cron troubleshooting and custom-command limitations](https://www.hostinger.com/support/1583514-troubleshooting-cron-jobs-at-hostinger/) and [Composer support](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/)
- [Cloudflare Browser Rendering pricing](https://developers.cloudflare.com/browser-rendering/pricing/) and [Browserbase pricing](https://www.browserbase.com/pricing)
- [Cloudflare R2 pricing](https://developers.cloudflare.com/r2/pricing/) and [OpenAI API pricing](https://developers.openai.com/api/docs/pricing)
