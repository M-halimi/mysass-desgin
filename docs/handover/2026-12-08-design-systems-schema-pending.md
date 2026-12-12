# Handover: Phase 6 design-system schema recovery

**Date:** 2026-12-08  
**Status:** VERIFIED for local MySQL schema recovery  
**Phase/task:** Phase 6 - workspace-backed design systems

## Finding

The first attempt created `design_system_tokens` but failed before recording migration 000010. Retrying then failed with “table already exists.” Inspection showed all 12 columns and the unique key existed, while the category index was missing. The generated category index name is 65 characters and the generated token foreign-key name is 67; MySQL limits index and constraint identifiers to 64 characters ([MySQL identifier length limits](https://dev.mysql.com/doc/refman/8.4/en/identifier-length.html)). Migration 000012 also had a 69-character generated index name.

## Fix and database impact

- Migration 000010 now checks whether the partially created table exists, preserves its columns and rows, and adds only missing indexes and the short-named workspace/theme foreign key. Fresh databases create the same complete schema with short identifiers.
- Migration 000012 now uses a short explicit index name. The components and versions migrations were unchanged.
- `php artisan migrate` completed migrations 000010, 000011, and 000012 on local MySQL `formiq`. No existing rows were deleted and no production database was accessed.
- The three new tables include workspace-scoped foreign keys; workspace/design-system deletion can cascade to their associated design-system records. Do not roll back after user data is saved, since the migration down methods drop these tables.

## Verification

- `php artisan migrate`: PASS; migrations 000010-000012 completed.
- `php artisan migrate:status`: PASS; all 16 migrations show `Ran`.
- `php artisan db:table design_system_tokens`: PASS; columns, unique/index keys, and composite theme/workspace foreign key are present.
- `php artisan db:table design_system_components`: PASS; component columns, unique key, and workspace/system foreign key are present.
- `php artisan db:table design_system_versions`: PASS; snapshot columns, indexes, and workspace/system/user foreign keys are present.
- PHP lint for migrations 000010 and 000012: PASS. Targeted Pint check: PASS.
- The full application test suite and authenticated dashboard flow were not run for this recovery. Reload the dashboard to confirm the original user path.

Never use `migrate:fresh`, `db:wipe`, or rollback on this populated database.
