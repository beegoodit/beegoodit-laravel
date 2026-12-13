# Changelog

All notable changes to `laravel-pwa` will be documented in this file.

## [Unreleased]

### Fixed
- The message list opens when a stored message can no longer be read, for example because its notification class was removed from the app: the message shows a placeholder with the reason. Before, the page failed with a PHP error.
- A message that cannot be read is marked as failed with the reason instead of being sent. Before, some were sent with the error text as their content.

### Added
- Initial release
- PWA manifest.json template
- Service worker with caching strategy
- PWA meta tags Blade partial
- Icon templates and placeholders
- Install prompt support


