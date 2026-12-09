# Changelog

All notable changes to `eloquent-userstamps` will be documented in this file.

## [Unreleased]

### Changed
- Requires Laravel 12 or 13 (Laravel 11 is no longer supported)

### Added
- `Userstamps::forget($user)` empties every stamp that names a user, for the app's user deletion
- `constrained(indexNames: [...])` names the two foreign keys
- Schema calls for the columns: `$table->userstamps()` (in the type of the host's user key), `numericUserstamps()`, `uuidUserstamps()`, `ulidUserstamps()` and `dropUserstamps()`
- `->constrained()` adds a foreign key that refuses deleting a user a stamp names; `->constrained()->nullOnDelete()` lets the database empty the stamps
- Initial release
- `HasUserStamps` trait for tracking created_by and updated_by
- Support for UUID and integer user IDs
- Configurable user model via auth config


