# Changelog

All notable changes to `filament-user-profile` will be documented in this file.

## [Unreleased]

### Added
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

