# Changelog

All notable changes to `filament-user-avatar` will be documented in this file.

## [Unreleased]

### Changed
- A user without an uploaded avatar gets initials drawn by the app (`laravel-initials-avatar`) instead of a picture from `ui-avatars.com`: no name goes to an outside service. The colour comes from the user's name (no longer from the Team), or from the model's own colour if it implements `HasAvatarColour`. `initials()` follows the same rules (first and last word, so "Roberto Vasquez Angel" is now `RA`).

### Added
- Initial release
- `HasAvatar` trait with automatic URL generation
- `AvatarService` for upload/delete operations
- Support for S3 and local storage
- Base64 image upload support (for OAuth avatars)
- User initials generation
- Filament avatar interface support


