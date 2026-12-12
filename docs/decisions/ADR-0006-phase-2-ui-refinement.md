# ADR-0006: Phase 2 public and workspace UI refinement

- **Status:** APPROVED
- **Date:** 2026-12-08
- **Approval:** The user replied "yes" to the supplied FORMIQ advanced UI/UX redesign brief.
- **Related work:** Phase 2 task 2.8; tasks 2.6 and 2.7 are independently VERIFIED.

## Context

The public homepage, first-use dashboard, and internal component reference needed to present one coherent product identity, clarify what is available, and make the existing design foundation easier to review. The homepage must not imply that scans, AI, exports, prices, or checkout already work. The dashboard must not invent project or audit metrics. The internal reference is a local design-system aid.

## Decision

Refine the public homepage, internal first-use preview, authenticated workspace dashboard, and internal component reference using the current Tailwind 4 CSS-first semantic tokens, shared Blade components, bundled Livewire/Alpine runtime, and English/French/Arabic locale behavior. Add page-specific layout styles, local-only illustrative interactions, clearer navigation and empty states, code examples, accessibility labels, and responsive/RTL treatment. A user-requested follow-up adds CSS floating/hover motion and native IntersectionObserver card reveals, while honoring reduced-motion preferences. Keep product status claims explicit.

Do not add a database migration, framework, runtime service, paid dependency, external API, scanner, AI provider, live price, or payment flow as part of this slice. Internal component routes remain environment-gated as before.

## Alternatives considered

- Keep the simple public page and starter dashboard: low change cost, but leaves the approved product positioning and available-action clarity unaddressed.
- Build separate visual patterns for each surface: simpler local markup, but weakens the shared system and increases theme/RTL drift.
- Add a separate UI framework or component dependency: could provide additional primitives, but introduces cost, integration risk, and a second interaction system where existing Blade components and Alpine are sufficient.

## Consequences and risks

- The homepage and dashboard CSS footprint grows. Keep new rules grouped by surface, consume semantic tokens, and check for overflow at the approved viewport sizes.
- Locale changes update page text, labels, document language, and direction in the browser. English/French remain LTR; Arabic uses RTL and code samples remain LTR.
- Static local interactions do not persist data and must be labeled accordingly. Do not describe illustrative examples as measured product output.
- No schema or persisted state changes are required. No new package, service, or paid cost is introduced.
- Existing auth routes and navigation behavior remain the source of working actions. The component-reference link is omitted if its local route is unavailable.
- The authenticated dashboard uses workspace-scoped records already selected by its controller. `Workspace::roleFor()` accepts an enum instance already returned by Eloquent's cast and still validates raw strings through `WorkspaceRole::from()`.
- A disposable SQLite database and synthetic verified user/workspace were created only to capture the authenticated dashboard; the temporary file was removed after review. The configured MySQL database was not changed or contacted.

## Security and performance

All user-visible sample text is static template content; no scanned-site content or user script is executed. No remote runtime calls or assets are added. The existing self-hosted font and icon assets are reused. Alpine is not initialized a second time. Responsive styles rely on CSS and local markup without introducing network payloads. The motion follow-up uses a native browser observer, unobserves each card after its first reveal, and adds no third-party animation library; it remains pending fresh browser review.

## Rollback and replacement

To roll back task 2.8, revert its page-specific edits in `resources/views/welcome.blade.php`, `resources/views/dashboard.blade.php`, `resources/views/workspaces/dashboard.blade.php`, `resources/views/internal/components.blade.php`, the compatible empty-state key props and workspace role-cast guard, associated additions in `resources/css/app.css` and locale/UI scripts, and its tests/documentation. Retain the original Phase 2 foundation components and token base. No product database or external-service rollback is needed. A future approved content-system or component approach may replace these page-specific patterns while preserving the honesty, RTL, accessibility, and semantic-token requirements.

## Approval boundary

This ADR records only the user-approved visual/UI scope. It does not authorize scanner/provider operations, live product integrations, database migrations, paid services, production changes, or deployment. The broader module authorization remains governed by ADR-0004 and its explicit exclusions.
