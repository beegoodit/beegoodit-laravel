# Laravel Initials Avatar

Initials avatars drawn by the app, as a small SVG that travels inside the page as a `data:` address. Nothing is fetched, and no name goes to an outside service such as `ui-avatars.com` (Filament's built-in default) or Gravatar.

- **Letters:** the first letters of the first and the last word ("Roberto Vasquez Angel" → `RA`), or the first two letters of a single word ("Octake" → `OC`). Words that do not start with a letter (digits, emoji) are skipped; an email address counts by its part before the `@`; any script works (`ölz bäcker` → `ÖB`). `?` when nothing is left.
- **Colour:** the owner's own colour if it has one; otherwise a colour from a fixed palette chosen by the name, so the same name always gets the same colour and people in a list differ.
- **Readable:** the text is white or near-black, whichever contrasts more with the background (WCAG).
- **Filament is optional.** The core needs only Laravel; the Filament provider is used only where an app sets it.

## Installation

```bash
composer require beegoodit/laravel-initials-avatar
```

Optionally publish the config (palette, number of letters, font):

```bash
php artisan vendor:publish --tag=initials-avatar-config
```

## Usage

```php
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;

InitialsAvatar::for('Jane Miller')->dataUri();             // colour from the name
InitialsAvatar::for('Octake Team', '#0f766e')->dataUri();  // the owner's own colour
InitialsAvatar::for('Jane Miller')->svg();                 // the SVG itself, e.g. for a PDF
```

An invalid own colour (not hex) is ignored and the colour of the name is used.

### Filament panels

Filament falls back to `ui-avatars.com` wherever a model gives no avatar. Set the provider on every panel:

```php
use BeegoodIT\LaravelInitialsAvatar\Filament\InitialsAvatarProvider;

$panel->defaultAvatarProvider(InitialsAvatarProvider::class);
```

### A model's own colour

A model with a colour of its own implements `HasAvatarColour`:

```php
use BeegoodIT\LaravelInitialsAvatar\Contracts\HasAvatarColour;

class Team extends Model implements HasAvatarColour
{
    public function avatarColour(): ?string
    {
        return $this->primary_color;
    }
}
```

`filament-tenancy`'s `HasBranding` trait already has `avatarColour()` (the Team's `primary_color`), so a Team model using it only declares `implements HasAvatarColour`.

## Used by

- `filament-user-avatar`: `HasAvatar::getFilamentAvatarUrl()` without an uploaded avatar.
- `filament-tenancy`: `HasBranding::getFilamentAvatarUrl()` without a logo, in the Team's colour.
- `filament-partners`: partner logos in the table.

## Testing

```bash
vendor/bin/phpunit -c packages/laravel-initials-avatar/phpunit.xml
```

A test fails if any package of this repository refers to `ui-avatars.com` or Gravatar again.
