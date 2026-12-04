# Changelog

All notable changes to `filament-user-profile` will be documented in this file.

## [Unreleased]

### Changed
- Appearance holds the theme only. Language, time zone and time format, the time zone map (`TimezonePicker`) and its data moved to `filament-i18n` (page "Language & region", `FilamentI18nPlugin`); the publish tag `filament-user-profile-timezone-data` is now `filament-i18n-timezone-data`. The package no longer requires `filament-i18n`.

### Fixed
- Appearance: the page title and the theme buttons (Light, Dark, System) are translated.

### Added
- Render hook `Dashboard::CARDS_RENDER_HOOK` (`filament-user-profile::dashboard.cards.after`) inside the dashboard's card grid: other packages add their own card there.
- `email_change_verification` config (default `false`): the profile page then confirms a new address by email before taking it over and notifies the old one (Filament's email change verification).
- `account_deletion` (default `true`) and `delete_account_using` (default `null`) config, and the contract `DeletesUserAccount`: hide account deletion, or delete through the host's own action; a `ValidationException` from it is shown to the user.
- `password_reset` config (default `false`): when `true`, the me panel calls `->passwordReset()`, so `/me/login` shows "Forgot password?" and Filament's reset pages exist.
- Initial release (Phase 1)
- `Profile` page with heading and basic structure
- `Password` page with heading and basic structure
- `Appearance` page with heading and basic structure
- `TwoFactor` page with heading and basic structure
- `UserProfile` facade for user menu items
- Conditional Two-Factor menu item registration (only if Fortify 2FA enabled)

