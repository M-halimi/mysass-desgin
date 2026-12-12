# ADR-0023: Bounded Studio undo and redo history

- Status: APPROVED within the user's existing Phase 6 authorization
- Date: 2026-12-09
- Scope: DS-03 undo and redo for saved Design Studio editor changes

## Context

The Studio autosaves validated token, component, and design-system metadata changes with optimistic locking, but offered no quick way to reverse a saved edit. Durable version snapshots are explicit checkpoints and are too coarse for this interaction. The authorized Phase 6 work permits completing this editor behavior without adding an external provider or production database change.

## Decision

- Keep undo and redo snapshots in server-managed Livewire component state. Lock the history and pending snapshot properties against client-side mutation.
- Record the state before each successful autosaved name, description, token, or component edit. Keep at most 20 snapshots per direction and discard redo history after a new edit.
- Apply each undo or redo through the existing validation, workspace update policy, `SaveDesignSystem` action, and optimistic lock. Do not create a design-system version for each step.
- Reset history when the editor reloads or changes theme, and after explicit save, publish, or version restore reloads editor state.
- Keep section edits outside this history. Continue using their existing validated and locked save path.
- Expose localized, accessible buttons and label the supported scope in the editor.

## Alternatives considered

1. **Bounded Livewire history (selected):** no schema or dependency change; small bounded state and existing authorization/concurrency handling are reused.
2. **Persist every edit as a database history row:** rejected for this slice because it adds write amplification, retention requirements, schema work, and overlaps explicit immutable checkpoints.
3. **Store history in browser-controlled Alpine state:** rejected because undo targets persisted workspace data and must not trust client-supplied prior values.
4. **Undo entire snapshots only:** rejected because the existing version feature already provides explicit whole-system checkpoints and is a different interaction.

## Security, performance, and cost

- History values are user-authored design data already loaded into the authorized editor; they contain no credentials or provider payloads. Livewire marks history properties as locked, and every write still requires the workspace update policy.
- Each step uses optimistic locking. If another session changes the system, the editor blocks further saves and leaves the concurrent database state intact.
- The stack holds at most 20 prior and 20 redo states. Each state is limited to the existing bounded design-system metadata, token set, and registered components. This increases Livewire payload size but creates no extra database rows.
- No paid service, package, external API, or background work is required.

## Dependencies and affected modules

Uses Laravel validation and policies plus the existing Livewire editor and `SaveDesignSystem` action. Affected modules: `app/Livewire/DesignSystems/Editor.php`, the Studio editor Blade view and CSS, EN/FR/AR copy, PHP/JavaScript tests, Phase 6 task/report records, and the handover. No other phase or roadmap numbering changes.

## Database impact, replacement, and rollback

No migration, MySQL write, backfill, or version row is added. Feature tests use the project's SQLite test database; the local MySQL schema was checked read-only. Rollback by removing the history properties/actions and UI while retaining normal autosave, explicit snapshots, and section editing. No database rollback or user-data deletion is needed.

## Approval

ADR-0004 and ADR-0007 authorize Phase 6 Studio improvements. This decision does not authorize production database changes, provider calls, paid services, or deployment.
