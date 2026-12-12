# ADR-0003: Laravel foundation and internal design system

- Status: APPROVED for the first Phase 2 implementation slice
- Date: 2026-12-07
- Scope: Phase 2 tasks 2.1-2.5 only; the approved first slice is VERIFIED. Later Phase 2 scope remains approval-gated.

## Context

The user approved a Laravel 13 foundation, the official Livewire starter kit, Tailwind 4 CSS-first design tokens, reusable Blade components, an internal local showcase, and a responsive application shell. The project must remain suitable for Hostinger shared hosting when the actual plan supports the required PHP and MySQL versions. Node is local asset tooling only. Existing Phase 1 browser security work and all uncommitted changes must be preserved.

## Decision

- Use Laravel 13 with the official Livewire starter kit as the authentication foundation, Livewire 4, Blade, and Livewire's bundled Alpine instance.
- Use Tailwind CSS 4 through its CSS-first theme declarations and Vite; use standard Vite instead of the starter's Vite Plus wrapper.
- Keep UI components as reusable Blade components unless server-driven behavior requires Livewire. Keep local interactions in the existing Alpine/JavaScript bundle.
- Self-host Noto Sans and Noto Sans Arabic variable fonts and Lucide SVG assets with their license notices in `docs/licenses/`.
- Register app preview and component showcase routes only in local/testing environments.
- Add no FORMIQ schema migration, scanner/provider integration, paid service, payment, AI, or marketplace behavior in this slice.

## Alternatives considered

1. **Official Livewire starter kit (selected):** uses Laravel's first-party authentication base and the stack already approved in `AGENTS.md`.
2. **Custom authentication foundation:** would duplicate supported Laravel starter behavior and increase security review and maintenance work without a demonstrated incompatibility.
3. **React, Vue, or Inertia:** would add a separate UI runtime and depart from the approved Blade/Livewire architecture.
4. **Vite Plus wrapper:** was part of the generated starter configuration and brought an unnecessary React dependency path. Standard Vite is used for the approved asset build.
5. **Externally hosted fonts/icons:** reduces bundled files but adds runtime network dependencies and third-party availability/privacy considerations. Self-hosted licensed assets were chosen.

## Security, accessibility, and performance consequences

- The starter-kit authentication routes exist, but database-backed authentication has not been exercised against an applied schema. No workspace or product authorization boundary is claimed.
- Internal reference routes are limited to local/testing. User-provided page content is not ingested, and no browser or external API is called.
- Browser-rendered content remains untrusted input in future phases. This UI work does not implement scanning or claim SSRF protection.
- Self-hosted font assets avoid third-party font requests. Variable font subsets and compiled Vite assets are included in the production build.
- Components use semantic HTML and local keyboard interactions. A full screen-reader audit has not been performed.
- LTR and dark-theme RTL viewport captures were inspected at five requested widths. The RTL showcase grid was constrained to the available content width, tooltip translation was corrected for RTL, and tab arrow-key navigation now follows reading direction. No horizontal overflow was measured. Reduced-motion and keyboard focus behavior were also checked; a full screen-reader audit has not been performed.

## Costs and dependencies

Locked foundation versions: Laravel 13.45.0, Livewire 4.4.12, Tailwind CSS 4.3.5, Vite 8.3.8, Pest 5.4.0, Pint 1.32.3, Noto font packages 5.3.1, and lucide-static 1.88.0. Node is needed only to build/develop local assets. There is no paid service or recurring provider cost in this slice.

## Affected modules and database impact

Affected: Laravel bootstrap/configuration, Vite/CSS/JS entry points, Blade layouts/components, local-only preview routes, tests, and project documentation. No FORMIQ migration was added or run; tests use in-memory SQLite. No production database state was changed.

## Replacement and rollback

The foundation follows conventional Laravel and Blade structure. Replacing the starter kit or build tooling later can be done by updating the authentication/build configuration and matching lock files while preserving the Blade component contracts. Roll back this slice by reverting its scaffold, UI, tests, generated build artifacts, and linked documentation. No data migration, provider shutdown, paid-service cancellation, or infrastructure rollback is required.

## Approval

The user explicitly approved this first Phase 2 slice on 2026-12-07. Its tasks 2.1-2.5 are VERIFIED as recorded in `TESTING.md`. Approval does not extend to the remaining Phase 2 work or later phases.
