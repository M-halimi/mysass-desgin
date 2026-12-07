# FORMIQ deployment and infrastructure feasibility

**Assessment date:** 7 December 2026. The exact Hostinger account/plan is not available in this workspace, so this is a conditional feasibility assessment.

## Repository and local environment inspection

| Check | Observed |
|---|---|
| Workspace | D:\Mysass-system-ds contains planning and governance documents; no Laravel app, Composer manifest, Vite config, or artisan file exists. |
| Git | Repository established; baseline commit `50a8a58` is tagged `phase-0-baseline` on branch `phase/1-browser-provider-poc`. |
| PHP CLI | 8.5.6 (Windows). Laravel 13's supported PHP range includes 8.5, but this local patch is behind the current PHP 8.5 patch release observed in the PHP release listing. |
| PHP extensions | cURL, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PDO, pdo_mysql, session, tokenizer, XML, zip, intl, and gd are present. |
| Composer | 2.9.7. |
| JavaScript tooling | Node 24.15.0 and npm 11.12.1. PowerShell's npm.ps1 shim is blocked by execution policy; npm.cmd runs. |
| MySQL client/server | No mysql or mariadb CLI was found. PDO MySQL is present. No local database connection was configured or tested. |
| Environment files | No .env or _bootstrap/.env exists under the workspace root. The open IDE tabs were not read because environment files can contain secrets. |
| Build/test status | Not applicable: there is no application or dependency manifest. No packages were installed and no tests/build were run. |

## Runtime and dependency verification

Versions below are the newest stable versions observed in official or package-maintainer sources on the assessment date; lock exact compatible versions only when the user approves an implementation phase.

| Dependency | Version observed | Decision |
|---|---:|---|
| Laravel | 13.45.0 | Use the 13.x series. Packagist metadata requires PHP ^8.3; Laravel's support table lists PHP 8.3-8.5. |
| PHP | 8.4.27 and 8.5.12 patch releases observed; PHP 8.6 exists but is outside Laravel 13's documented range | Keep a PHP ^8.4 compatibility floor per the brief; prefer PHP 8.5 in development/production if the exact Hostinger plan supports it. PHP 8.4 moves to security-only support after 31 December 2026. |
| Livewire | 4.4.11 | Compatible metadata includes Laravel 13. It bundles Alpine, so do not add a separate Alpine runtime. |
| Alpine.js | 3.17.6 bundled with Livewire 4.4.11 | Use Livewire's Alpine instance for local interactions. |
| Tailwind CSS | 4.3.5 | Use Tailwind 4's CSS-first theme and first-party Vite integration. |
| Laravel AI SDK | v1.0 is stable | Defer installation until AI Fix Studio; verify provider and structured-output requirements then. |

## Hostinger shared-hosting feasibility

The requested split is feasible in principle for the Laravel web application at low initial volume: PHP + MySQL serve web requests; Node compiles assets before deployment; database-backed queues and cron handle bounded work; the browser and AI run as external APIs. It is conditional on the actual plan.

Hostinger's current support article says Laravel runs on Web and Cloud hosting, but its auto-installer documentation currently describes Laravel 12.x and recommends PHP 8.2. That installer path does not establish Laravel 13 compatibility. Laravel 13 requires PHP 8.3 or higher, so manually deploying the Laravel 13 app must use a plan-level PHP version within Laravel's supported range. Verify the account's CLI and web PHP versions separately.

Before deployment, confirm all of these in hPanel/support:

1. PHP 8.4 or 8.5 is available for both HTTP and cron CLI; required extensions include PDO MySQL, cURL, DOM, fileinfo, mbstring, OpenSSL, tokenizer, and XML.
2. Composer and SSH are available for dependency installation/deployment, or dependencies can be built in CI and uploaded safely.
3. MySQL database version, connection count, storage quota, backup behavior, and utf8mb4 support meet Laravel's documented database requirements.
4. The web root can point to Laravel public/. If not, the application, vendor/, .env, and storage/ must remain outside public_html, with only the public entry point and compiled assets exposed. If neither safe arrangement is supported, do not deploy the app on that plan.
5. Cron supports a one-minute scheduler tick, bounded PHP CLI execution, and the required artisan command. Check maximum execution time, memory, process quotas, and whether overlapping tasks can be prevented.
6. Outbound HTTPS to the selected browser, mail, AI, storage, and payment APIs works and has no restrictive firewall/rate limit.
7. Private files can be kept outside the public web root; storage capacity, backups, restore, inode limits, and retention are known.
8. The plan's real CPU/RAM/process limits support the expected PHP request and queue workload.

Use Laravel's database queue, not a persistent worker. Dispatch short bounded work from scheduled cron runs and make each job idempotent, retryable, timeout-bounded, and safe to resume. Browser execution and image comparison do not run on the Hostinger PHP process. If the plan cannot meet safe document-root, cron, or runtime requirements, move only that workload or the PHP application to a suitable managed service; do not make a VPS a hidden requirement.

## External service contracts

| Service | Need | MVP handling |
|---|---|---|
| Browser automation | Isolated rendered-page capture, computed styles, DOM geometry, and screenshots with enforced egress controls | Mandatory provider adapter; no vendor selected until the SSRF proof of concept passes. |
| AI | Structured, schema-validated recommendations grounded in selected audit evidence | Optional until AI Fix Studio. Use Laravel AI SDK behind an adapter, strict token/cost caps, retries, and usage ledger. |
| Object storage | Private screenshots, report assets, and authorized package archives | Start with private Laravel Storage if quota/backups are acceptable; otherwise use an S3-compatible private bucket. |
| Transactional email | Verification, invitation, report, purchase, and security notifications | Use a verified SMTP/API provider; confirm delivery, limits, data terms, and pricing. |
| Payment | Manual invoice/bank transfer verification first; adapter boundary for later gateways | Do not integrate a live provider until Moroccan merchant eligibility, settlement, fees, refund flows, and legal obligations are verified. |

## Cost model for an early MVP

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
- [Cloudflare Browser Rendering pricing](https://developers.cloudflare.com/browser-rendering/pricing/) and [Browserbase pricing](https://www.browserbase.com/pricing)
- [Cloudflare R2 pricing](https://developers.cloudflare.com/r2/pricing/) and [OpenAI API pricing](https://developers.openai.com/api/docs/pricing)
