# ADR-0024: Design Studio primitive and semantic token layers

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-09
- Scope: DS-03 token-layer foundation for source values and semantic aliases

## Context

The Studio stored one value for each semantic token. That made repeated values difficult to manage and provided no explicit relationship between reusable source values and semantic design roles. Phase 6 is authorized to improve the Studio's local authoring and deterministic exports. This increment must preserve existing token values and downstream readers, keep component references meaningful, and remain independent of scanners and external providers.

## Decision

- Add a layer discriminator and optional source-token key to the existing theme token table. Legacy rows are semantic by default.
- Backfill each existing semantic token with a primitive row containing its current value, then reference that row from the semantic token. Do not rewrite the existing semantic value or immutable version snapshots.
- Keep references inside the same theme and require matching token category and value type. References must target primitive rows; use a composite same-theme foreign key and application validation.
- Materialize the resolved primitive value into the semantic row when a source changes. This preserves the existing token read contract for reports and package consumers.
- Keep component configurations pointed at semantic tokens. This slice does not add component-level or responsive token layers, arbitrary CSS overrides, or user-defined breakpoints.
- Allow validated optional reference metadata in imports and exports. Continue accepting legacy imports without mappings. Emit deterministic semantic CSS aliases from validated references.
- Preserve layer metadata and user rows on migration rollback; both migration down paths are intentionally no-ops.

## Alternatives considered

1. **Normalized primitive rows with semantic references (selected):** supports reuse and relinking while retaining the existing saved semantic value contract through materialization.
2. **Add a second primitive JSON document per theme:** rejected because it would duplicate validation/persistence and lack relational constraints for same-theme references.
3. **Resolve semantic values only at read time:** rejected because existing report, preview, and export consumers expect saved token values and would all need coordinated migration.
4. **Allow arbitrary CSS aliases or overrides:** rejected because that expands input into executable styling strings and would bypass the current token-type validation boundary.
5. **Store primitive values only in the browser:** rejected because mappings must survive save, duplicate, version restore, import, and export under server authorization.

## Security, performance, and cost

- Reference targets are validated in the application and constrained by the composite foreign key. A target must belong to the same theme, use the primitive layer, and match category and value type.
- Components may continue consuming only semantic tokens; user input is not emitted as raw CSS.
- Saving a source updates its bounded set of aliases. Normal reads and package output remain local database operations; no provider, background job, or paid service is involved.
- The additive backfill duplicates one bounded token row per existing semantic token. On the current local database this added 132 rows and no new table.
- No raw provider payloads, credentials, or new user-authored markup are stored.

## Dependencies and affected modules

Uses the existing Laravel/Eloquent token model, SaveDesignSystem, defaults/preset creation, duplication, Livewire editor and local preview, snapshot restore, token import, package generation, API controller validation, translations, and Studio tests. The implementation adds migrations 000025/000026. Project documentation, security notes, testing record, task tracker, roadmap status, and handover are updated. No new package or service dependency is introduced.

## Database impact, replacement, and rollback

Migrations 000025/000026 add the layer/reference columns, index, and composite foreign key, then clone current semantic values into primitive source rows and link them. They were applied to the developer's local MySQL 8.4.3 database only. Existing semantic values, systems, themes, components, and immutable snapshots were retained. The local schema now reports 30 applied migrations, 43 tables, and 264 Studio tokens (132 per layer) with zero invalid references.

Both migrations intentionally preserve columns and rows in down(). To roll back application code, revert the model/action/UI/import/export code while retaining the schema and data. Older code ignores primitive rows and continues reading materialized semantic values. If older application code edits semantic values while the layered implementation is inactive, reconcile those values to their primitive sources before re-enabling this implementation. Do not drop token rows or columns as an automatic rollback.

## Verification

- Full Pest suite: 150 tests passed; focused authoring/package scope: 27 tests passed.
- Scoped PHPStan: 0 errors; JavaScript suite: 16 tests passed; Pint, 384-file PHP lint, Node syntax, Blade cache, 12 Studio routes, and Vite production build passed.
- Local MySQL migration/count and reference integrity checks passed; a transaction smoke covered create/save/relink/duplicate/package alias and was rolled back.
- Studio browser responsive/keyboard/screen-reader review and a full Studio HTTP request-flow smoke against MySQL remain pending.
- No production database, provider, paid service, or deployment was accessed.

## Approval

ADR-0004 and ADR-0007 authorize the Phase 6 Studio work. This decision does not authorize production database changes, scanner/provider work, live payment processing, paid services, or deployment.
