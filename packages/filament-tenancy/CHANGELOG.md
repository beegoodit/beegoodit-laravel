# Changelog

All notable changes to `filament-tenancy` will be documented in this file.

## [Unreleased]

### Changed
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


