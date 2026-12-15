# Changelog

All notable changes to `filament-user-profile` will be documented in this file.

## [Unreleased]

### Security
- Requesting a password reset answers the same whether an account exists or not. Filament's page said "We can't find a user with that email address", and in Filament 4 "Please wait before retrying" only for an existing account. It now says "Check your email: if an account exists for this address, we have sent it a link", in all six languages. Every request takes at least half a second, so the time does not tell either (older Filament versions answered faster for an unknown address).
- `/me/login` asks a user with two-factor on for the code from their app or a recovery code, after the password and after an emailed sign-in code. Before, it signed them in without. **Upgrade:** read "Before you update" in the README first, or users may be locked out.
- Showing and renewing the recovery codes and switching two-factor off ask for the password, or for a code if the user has no password. The methods `disable()` and `regenerateRecoveryCodes()` of the `TwoFactor` page are gone; they are the actions `disableTwoFactor` and `regenerateRecoveryCodes`.

### Removed
- The page `TwoFactorChallenge`, which nothing registered.

### Changed
- The package requires `laravel/fortify`, which it already used.
- Appearance holds the theme only. Language, time zone and time format, the time zone map (`TimezonePicker`) and its data moved to `filament-i18n` (page "Language & region", `FilamentI18nPlugin`); the publish tag `filament-user-profile-timezone-data` is now `filament-i18n-timezone-data`. The package no longer requires `filament-i18n`.

### Fixed
- The two-factor page shows the recovery codes after the setup and on demand (the list was always empty), and removes a setup that was never confirmed.
- Changing the password at `/me/password` keeps the user signed in and shows the message; their other sessions still end.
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

