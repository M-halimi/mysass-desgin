# ADR-0005: Public Uiverse button catalog snapshot

- Status: APPROVED for the standalone Phase 6 task 6.5
- Date: 2026-12-08
- Scope: Public, read-only catalog of the official Uiverse Buttons collection. This does not approve live synchronization, other Uiverse categories, workspace-authored catalog items, or production deployment.

## Context

The user asked to show all Uiverse buttons on the FORMIQ website so visitors can preview and copy them for their own sites. The official `uiverse-io/galaxy` repository publishes button snippets as individual HTML files with creator and tag comments. The reviewed snapshot contains 1,231 files and is pinned to commit `adbd2adde0a299a3956ea288fb444ec01891ca41`.

The catalog is a global read-only resource. It stores no user or workspace data and does not require the Phase 3 identity database boundary. This is separate from the workspace-backed Design System Studio and does not change its prerequisites.

## Decision

- Publish `/buttons` as a public page linked from the marketing navigation and footer.
- Import a versioned snapshot from a local checkout of the official repository. Keep the 1,231 original snippets, a metadata manifest, source commit, and upstream MIT license in the application repository.
- Add server-side name/creator/tag search, popular-tag filtering, 24-item pages, isolated previews, and copyable source code with creator and source links.
- Use a separate Tailwind preview stylesheet that scans the imported snippets. Do not add an external library or a production Node runtime.
- Serve each preview in an iframe with script execution disabled, a restrictive Content-Security-Policy, no referrer, and no external resource access. Remove anchor destinations in previews while preserving the original code in the escaped copy panel.
- Keep the imported code outside the public document root. Escape it in listings; only the sandboxed preview response renders it as HTML.
- Preserve creator comments and the MIT notice. Link each item to its Uiverse post and the pinned GitHub source.
- Refresh through the local importer with an explicit upstream commit SHA and review the resulting data/license changes. No Uiverse request occurs during normal page views.

## Alternatives considered

1. **Pinned local snapshot (selected):** provides complete browsing and code copy without runtime external availability, rate limits, or data exposure to Uiverse.
2. **Fetch or scrape Uiverse during requests:** rejected because availability, response time, pagination, and markup changes would affect visitors and create an external runtime dependency.
3. **Embed Uiverse pages:** rejected because it would not provide a FORMIQ-native searchable catalog and would rely on a third-party frame.
4. **Database-backed catalog:** unnecessary for immutable shared source material and would add migrations and database load without user editing or workspace ownership.
5. **Local developer-only reference:** rejected after the user clarified that the catalog should appear on the website.

## Security, accessibility, and performance consequences

- Imported snippets are treated as untrusted. The importer rejects script, frame, object/embed, form, meta/base/link tags, inline event handlers, and `javascript:` URLs. Preview responses block scripts, network connections, external resources, forms, and nested frames. Anchor `href` attributes are removed in the preview only.
- Code displayed in the catalog is HTML-escaped. Copying returns the original snippet, including its creator comment.
- Search and pagination run against a small local manifest. Only the current 24 snippets are read for code panels; previews use lazy iframes. The route makes no catalog network request.
- Keyboard controls use native forms, links, details, buttons, and labeled iframes. The page follows the selected LTR/RTL direction and localized English/French/Arabic labels. Preview animation respects reduced motion.
- The imported snapshot occupies approximately 3.44 MB. The generated Tailwind preview stylesheet is approximately 195.48 KB before gzip (25.61 KB gzip in the recorded build).
- A public route is available in code after deployment. No production deployment was performed; hosting and asset delivery are unverified.

## Costs and dependencies

- No paid service, external API, database, or new package dependency is required.
- The implementation uses the existing Laravel route/view stack, Vite, and Tailwind CSS. `resources/css/uiverse-preview.css` explicitly scans the static snippets.
- The full MIT license is stored with the data and in `docs/licenses/Uiverse-MIT.txt`; creators and sources are credited in the UI and manifest.

## Affected modules and database impact

- Public routes and controller: `/buttons` and `/buttons/{button}/preview`.
- Public landing navigation, Blade catalog/preview views, copy feedback, translated labels, and Vite/Tailwind preview assets.
- Static imported data and local refresh tooling under `resources/data/uiverse-buttons/` and `tools/import-uiverse-buttons.mjs`.
- Project task/status, security, license, architecture, testing, and change-log documents.
- Database impact: none. No migration, user state, workspace binding, or MySQL access is involved.

## Migration, replacement, and rollback

- Re-import the upstream source only with the local script, a reviewed official checkout, and an explicit commit SHA. The generated manifest records the pinned source commit.
- If the catalog later needs favorites, user edits, moderation, or workspace ownership, design a separate schema and authorization review before moving it into the database.
- Roll back by removing the two public routes, controller, catalog and preview views, preview CSS/Vite input, landing-page links/translations, imported data, importer, license notices, tests, and this ADR/report reference. No database or external service rollback is needed.

## Approval

On 2026-12-08, after selecting the full catalog, the user clarified: “I want you to put them so they show on my website.” This explicitly approves the public static catalog described here. Live synchronization and production deployment remain separate actions.
