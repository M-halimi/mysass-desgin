# ADR-0013: Shared Studio component registry and Button Library export

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-08
- Scope: Phase 6 DS-05 integration and deterministic package-format-v2 output

## Context

The Design Studio stored Button, Input, and Card records and exposed token mapping controls, but their defaults, allowed fields, validation categories, editor states, and package validation were maintained separately. The public Button Library already held a pinned read-only snapshot of 1,231 Uiverse Buttons, but the Studio and its exports did not point to that catalog or carry its reusable metadata.

The Phase 6 scope allows the Studio and deterministic saved-data export to reuse the public Button Library definitions. It does not allow request-time scraping, automatic catalog sync, other Uiverse categories, or production deployment. Imported snippets are untrusted and remain subject to the existing isolated preview boundary.

## Decision

- Add `ComponentRegistry` as the single allow-list for first-party Button/Input/Card defaults, token fields/categories, variants, and preview states. Reuse it in design-system creation, the editor, save validation, package validation, and package output.
- Add `ButtonLibraryCatalog` as the shared access boundary for the pinned manifest, safe snippet lookup, catalog summary, export metadata, and upstream license notice. Public catalog pages continue to use the committed snapshot and isolated preview route.
- Generate a compact `summary.json` together with the manifest in the local importer. Studio renders only this summary, so its Livewire requests do not parse the full catalog metadata. Tests compare the summary with the source manifest.
- Add `component-registry.json` and metadata-only `button-library.json` to deterministic package exports. Preserve creator handles, tags, Uiverse/GitHub source links, source commit, and MIT notice. Do not bundle Uiverse HTML/CSS snippets in packages.
- Keep package format version 2 and existing design-system snapshot schema version 1. Add no database column or migration; the existing configuration JSON and source snapshot are sufficient.

## Alternatives considered

1. **Shared code registry and metadata-only catalog export (selected):** removes mismatches between editing, validation, and export while keeping the pinned catalog static and preview isolation intact.
2. **Keep the three component allow-lists duplicated:** rejected because changes could diverge between initial data, save validation, and export validation.
3. **Copy Uiverse snippets into the Studio/package:** rejected because community code is untrusted and not needed to define workspace component tokens; it would increase the execution and license surface.
4. **Fetch or synchronize Uiverse during requests:** rejected because it adds runtime availability, privacy, rate-limit, and content-change dependencies outside the authorization.
5. **Create database-backed catalog records:** rejected because the catalog is immutable shared source material, not workspace-owned state.

## Security, performance, and accessibility consequences

- Registry keys and fields are allow-listed in server code; user-supplied component keys cannot expand the accepted configuration schema.
- Manifest IDs and filenames are constrained, and source links are restricted to HTTPS Uiverse/GitHub hosts. Preview HTML remains outside the public root and continues to use the isolated route with scripts, forms, nested frames, and network connections blocked.
- Exported catalog entries are JSON metadata only. The ZIP carries creator/source attribution and the upstream MIT notice, but no snippet files or runnable Uiverse code.
- `summary.json` is a small generated static artifact used by the Studio. Full metadata is loaded only for the public catalog and package generation. Re-import tooling refreshes the summary and manifest together.
- The Studio integration uses a native anchor and existing locale copy. No new JavaScript, package, external service, database query, or request-time network call is introduced.

## Costs and dependencies

- No paid service or new package dependency. The exported ZIP grows to include the catalog metadata, source attribution, and license notice; no executable catalog assets are added.
- The importer must regenerate `summary.json` whenever the pinned manifest changes. Tests fail if its count/source commit diverge from the manifest.

## Affected modules and database impact

- `app/Support/DesignSystems/ComponentRegistry.php`, `app/Support/ButtonLibrary/ButtonLibraryCatalog.php`
- Studio defaults/save/editor, public catalog controller, and deterministic ZIP generator
- Studio Blade/CSS/localization, catalog importer/static summary, feature and localization tests
- README, architecture/security/change log, Phase 6 report, task/status records, and handover
- Database impact: none. Existing component JSON is retained; no migration or MySQL write is performed.

## Replacement and rollback

If a future component system supersedes this registry, migrate the three consumers and package schema together, with compatibility tests for stored component JSON and old snapshots. A catalog license or provenance change requires reviewing the export notice before replacing the pinned source.

Rollback this increment by reverting its support classes, controller/editor integration, UI/export files, generated summary/importer change, tests, and documentation. Existing user component rows remain valid and should be preserved. No database rollback is needed. Previously downloaded ZIP files are standalone copies and are not recalled by a code rollback.
