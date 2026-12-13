# Changelog

All notable changes to `filament-tenancy` will be documented in this file.

## [Unreleased]

### Changed
- The migration that adds `description` to the team table is published again (tag `tenancy-description-migration`) and no longer runs by itself: the app owns that table. **Upgrade:** an app without the column publishes it and migrates. An app that has the column does nothing; if the automatic migration ran there, its row `2026_11_29_000001_add_description_to_teams_table` in the `migrations` table stays and is harmless.
- A Team without a logo gets initials drawn by the app in its own colour (`laravel-initials-avatar`) instead of a picture from `ui-avatars.com`: no Team name goes to an outside service. `HasBranding` gets `avatarColour()`, so a Team model can declare `HasAvatarColour` without code.

### Removed
- `ThemeRenderer::getAvatarUrlFixScript()` and the script it added to every page: it only rewrote `ui-avatars.com` addresses.

### Added
- Published tag `tenancy-migrations` now includes `create_teams_table` and `create_team_user_table` stubs for fresh Laravel apps (run before `add_team_branding`)

### Changed
- `add_team_branding` migration no longer adds `slug` (slug is created by `create_teams_table` for new installs; existing apps keep existing slug column)
- Package renamed from `filament-team-branding` to `filament-tenancy` to better reflect its scope
- Namespace changed from `BeeGoodIT\FilamentTeamBranding` to `BeeGoodIT\FilamentTenancy`
- Migration tag changed from `team-branding-migrations` to `tenancy-migrations`

### Added
- Initial release
- `HasBranding` trait for team models
- Logo upload with S3 support
- Primary/secondary color customization
- OAuth provider and tenant ID fields
- whereOAuthTenant scope for team lookup
- Team registration and profile management pages (coming soon)


