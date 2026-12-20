# Changelog

All notable changes to `eloquent-rich-crud` will be documented in this file.

## [Unreleased]

### Breaking changes
- Models using `Provisionable` reject direct updates and dirty saves with `MustUseRevise` by default. See the README migration steps.

### Changed
- Prefer sibling `Actions` classes and container-resolved `handle()`, retaining explicit overrides, same-namespace lookup and static `run()` compatibility.
- Clear write permissions after successful and failed allowed writes.

### Added
- Independent per-model guards via `guardsCreates()`, `guardsUpdates()` and `guardsDeletes()`. Each defaults to true.
- `revise()`, `reviseActionClass()` and `updateAllowed()` for guarded model updates.
- Laravel Boost guidelines for consumers.
- `Provisionable` trait guarding `creating` / `deleting`
- `provision()` / `deprovision()` dispatching `{namespace}\Provision{Class}` / `Deprovision{Class}`
- `createAllowed()` / `deleteAllowed()` hatches for trusted domain actions and naked factories
