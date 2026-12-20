# BeeGoodIT Filament User Profile

User profile settings pages for Filament applications. Provides ready-to-use pages for profile management, password changes, appearance settings, and two-factor authentication.

## Installation

```bash
composer require beegoodit/filament-user-profile
```

## Configuration

Publishable keys in `config/filament-user-profile.php` (defaults keep older hosts on panel id `portal`):

| Key | Default | Purpose |
|-----|---------|---------|
| `sign_in_methods` | `['password']` | Offered sign-in forms, first item shown first. `email_code` needs the package migration. Registration off does not create users. The code mail uses the host mailer and is not queued. Code sign-up needs a nullable `users.password`, same as Discord. |
| `tenant_panel_id` | `portal` | Filament id of the tenant panel (`getPanel`, “Back to …” nav, Socialite / logout route prefixes) |
| `tenant_panel_vite_theme` | `resources/css/filament/portal/theme.css` | Shared Vite theme for `/me` (match `resources/css/filament/{tenant_panel_id}/theme.css`) |

Example (Octake):

```php
// AppServiceProvider::register()
config([
    'filament-user-profile.tenant_panel_id' => 'teams',
    'filament-user-profile.tenant_panel_vite_theme' => 'resources/css/filament/teams/theme.css',
]);
```

## Setup

### 1. Configure Tailwind CSS (Required)

If you're using Tailwind CSS v4, you need to ensure Tailwind can scan the package's Blade templates for classes. The setup depends on whether you're using Filament panels.

#### Option A: Using Filament Panels (Recommended)

If your package views are rendered through Filament panels, you need to:

1. **Create or update your Filament theme CSS file** (e.g., `resources/css/filament/portal/theme.css`):

```css
@import '../../../../vendor/filament/filament/resources/css/theme.css';

@source '../../../../app/Filament/**/*';
@source '../../../../resources/views/filament/**/*';
@source '../../../../vendor/beegoodit/filament-user-profile/resources/views/**/*.blade.php';
```

**Note**: If you're using a local path repository (monorepo), you must also add the path to the original package directory:
```css
/* Path from resources/css/filament/X/theme.css to monorepo package views */
@source '../../../../../../../composer/beegoodit-laravel/packages/filament-user-profile/resources/views/**/*.blade.php';
```
> [!TIP]
> Use a wildcard to cover all beegoodit packages if you have many:
> `@source '../../../../../../../composer/beegoodit-laravel/packages/*/resources/views/**/*.blade.php';`

2. **Register the theme in your panel provider**:

```php
public function panel(Panel $panel): Panel
{
    return $panel
        ->viteTheme('resources/css/filament/portal/theme.css') // ← Must include this
        ->pages([
            // ... your pages
        ]);
}
```

3. **Include the theme in Vite** (`vite.config.js`):

```javascript
input: [
    'resources/css/app.css',
    'resources/js/app.js',
    'resources/css/filament/portal/theme.css', // ← Must be here
],
```

#### Option B: Not Using Filament Panels

If you're not using Filament panels, add the `@source` directive to your main CSS file:

```css
@import 'tailwindcss';

@source '../../vendor/beegoodit/filament-user-profile/resources/views/**/*.blade.php';
```

#### After Configuration

Rebuild your CSS assets:
```bash
npm run build
# or for development:
npm run dev
```

**Important**: If Tailwind classes don't work in your package views, check:
- ✅ The panel provider uses `->viteTheme()` pointing to your theme CSS
- ✅ The theme CSS file includes `@source` directives for the package views
- ✅ The theme CSS is included in Vite's `input` array
- ✅ CSS assets have been rebuilt after changes

### 2. Language, Time Zone and Time Format

These settings, the time zone map and its data are in `beegoodit/filament-i18n`: add its plugin to the Me panel (see that package's README, "Language & region"). The Appearance page here holds the theme only.

Other packages can add a card to the `/me` dashboard through the render hook `Dashboard::CARDS_RENDER_HOOK` (`filament-user-profile::dashboard.cards.after`); filament-i18n's plugin adds its "Language & region" card that way.

### 3. Publish Two-Factor Authentication Migration (Required for 2FA)

If you want to use the Two-Factor Authentication page, you need to publish and run the migration:

```bash
php artisan vendor:publish --tag=filament-user-profile-migrations
php artisan migrate
```

**Note**: The Two-Factor Authentication page will only appear in navigation if:
- Laravel Fortify's two-factor authentication feature is enabled
- The required database columns exist (`two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`)

If the columns are missing, a warning will be logged and the page will be hidden from navigation.

The `User` model needs Fortify's `TwoFactorAuthenticatable` trait.

**What it does for a user with two-factor on:**

- `/me/login` asks for the code from their app, or a recovery code, after the password and also after an emailed sign-in code. Fortify keeps the secrets and checks the codes; a code and a recovery code work once. Five wrong answers block that user's next ones for a minute, from every address. This is not an option: it applies wherever Fortify's two-factor feature is on.
- The recovery codes are shown right after the setup. Showing them later, renewing them and switching two-factor off ask for the password, or for a code if the user has none.

**What it does not cover:**

- Signing in with Discord or Microsoft (`filament-oauth`) does not ask for the code; those accounts have their own two-factor.
- Other panels with their own `->login()`. Give them the same step: `->multiFactorAuthentication([app(\BeegoodIT\FilamentUserProfile\Auth\FortifyTwoFactor::class)])`.

> **Before you update an app from a version without this step:** users who switched two-factor on were never asked for a code and never saw their recovery codes. If the code is no longer in their app, they are locked out. Count them first, then tell them, or switch it off for them:
>
> ```php
> // In the app: php artisan tinker
> User::whereNotNull('two_factor_confirmed_at')->count();
>
> // Switch it off for one user, also when somebody lost their phone and their recovery codes
> app(\Laravel\Fortify\Actions\DisableTwoFactorAuthentication::class)($user);
> ```

### 4. Translations (Optional)

The package includes translations for English, German, Spanish, Romanian, Hungarian, and Croatian. Translations are automatically loaded and available without any setup.

If you want to customize translations, you can publish them:

```bash
php artisan vendor:publish --tag=filament-user-profile-lang
```

This will copy the translation files to `lang/vendor/filament-user-profile/` where you can customize them.

### 5. Registration (Optional)

By default, registration on the `/me` panel is disabled. You can enable it by publishing the configuration file and setting `registration` to `true`:

```bash
php artisan vendor:publish --tag=filament-user-profile-config
```

Then in `config/filament-user-profile.php`:
```php
return [
    'registration' => true,
];
```

### 5a. Password reset (Optional)

`/me/login` is the central login for all panels. By default it offers no password reset. Set `password_reset` to `true` and the login shows **Forgot password?**; the me panel then gets Filament's pages to request a reset link and to set a new password (`->passwordReset()`):

```php
return [
    'password_reset' => true,
];
```

The reset email goes through the host's mailer, so the host needs working mail. To send the same email yourself (for example after creating a user), use Filament's `ResetPassword` notification with the me panel's URL, as Filament's own request page does:

```php
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Password;

Filament::setCurrentPanel('me');

Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
    ['email' => $user->email],
    function ($user, string $token): void {
        $notification = app(ResetPassword::class, ['token' => $token]);
        $notification->url = Filament::getResetPasswordUrl($token, $user);
        $user->notify($notification);
    },
);
```

Panels with their own login (not `/me`) switch it on in their own provider with `->passwordReset()`.

### 5b. Email change verification (Optional)

By default, a new email address entered on the profile page is saved at once. Set `email_change_verification` to `true` and the address only changes once its owner opens the link sent to it; the old address gets a notice with a link to block the change (Filament's `->emailChangeVerification()`, used by this package's own profile page).

Switch it on together with `password_reset`: otherwise someone with a stolen session can change the address and then reset the password.

### 5c. Account deletion

The profile page offers **Delete account** (password users confirm with their password, OAuth users by signing in again). Two config keys control it:

| Key | Default | Meaning |
|---|---|---|
| `account_deletion` | `true` | `false` hides the section and refuses the actions. |
| `delete_account_using` | `null` | A class implementing `BeegoodIT\FilamentUserProfile\Contracts\DeletesUserAccount`. Empty: the user's row is deleted. |

Bind your own deleter when deleting a user means more than deleting the row, for example data to keep or rules that refuse:

```php
use BeegoodIT\FilamentUserProfile\Contracts\DeletesUserAccount;
use Illuminate\Contracts\Auth\Authenticatable;

class DeleteAccount implements DeletesUserAccount
{
    public function delete(Authenticatable $user): void
    {
        // Throw a ValidationException to refuse; its first message is shown under the password field.
        app(MyDeleteUserAction::class)->handle($user);
    }
}
```

### 6. Locale Middleware

The settings panel (`/settings`) automatically includes locale middleware to apply the user's language preference. The package will:

1. First try to use your application's `App\Http\Middleware\SetLocale` middleware (if it exists)
2. Fall back to `BeeGoodIT\FilamentI18n\Middleware\SetLocale` from the `beegoodit/filament-i18n` package

This ensures the settings pages are displayed in the user's selected language.

### 6. Register Pages in Your Panel Provider

Add the profile pages to your Filament panel:

```php
use BeeGoodIT\FilamentUserProfile\Filament\Pages\Profile;
use BeeGoodIT\FilamentUserProfile\Filament\Pages\Password;
use BeeGoodIT\FilamentUserProfile\Filament\Pages\Appearance;
use BeeGoodIT\FilamentUserProfile\Filament\Pages\TwoFactor;
use BeeGoodIT\FilamentUserProfile\Facades\UserProfile;

public function panel(Panel $panel): Panel
{
    return $panel
        ->pages([
            Profile::class,
            Password::class,
            Appearance::class,
            TwoFactor::class,
        ])
        ->userMenuItems(
            UserProfile::getUserMenuItems()
        );
}
```

### 7. URLs

Pages will be automatically available at:
- `/portal/profile` (or your panel path + `/profile`)
- `/portal/password`
- `/portal/appearance`
- `/portal/two-factor`

**Note**: These pages are user-specific (not tenant-specific) and are accessible outside the tenant context, similar to the logout route. They use `isTenanted(): false` to ensure they're not scoped to a tenant.

The URLs follow your panel's configured path automatically.


## Unified Login

This package provides a `UnifiedAuthenticate` middleware to redirect unauthenticated users from any panel (e.g., Admin, Player) to the central `/me/login` page provided by this package.

### Usage

1. **Disable Native Login** on your other panels.
2. **Register Middleware** in your other panel providers.

```php
use BeeGoodIT\FilamentUserProfile\Http\Middleware\UnifiedAuthenticate;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        // Remove ->login() or ->loginRoute()
        ->authMiddleware([
            UnifiedAuthenticate::class,
             // ... other middleware
        ]);
}
```

This will ensure that all unauthenticated access to your panel redirects to the User Profile login page.

## Public layout theme toggle

Use `<x-filament-user-profile::appearance-toggle />` on non-Filament pages (marketing site, legal pages, etc.) so visitors can switch light, dark, or system theme. It uses the same contract as Filament panels:

- `localStorage` key: **`theme`** (values: `light`, `dark`, `system`)
- Dispatches **`theme-changed`** on the window (Filament's `dark-mode.js` listens and updates `html.dark`)
- No server-side persistence — preference stays in the browser only

### Requirements

1. **Anti-flash script in `<head>`** — include before your CSS so the correct mode applies on first paint:

```blade
@include('filament-user-profile::partials.theme-head')
```

Optional default when nothing is stored yet: `@include('filament-user-profile::partials.theme-head', ['defaultThemeMode' => 'system'])`

2. **Filament core scripts** — the toggle relies on Filament's Alpine store and dark-mode listener:

```blade
@filamentScripts(withCore: true)
```

3. **Tailwind `dark:` utilities** — style your layout for dark mode on `body`, headers, links, etc. Public CSS must use Filament's class-based dark variant (not OS `prefers-color-scheme` alone):

```css
@import 'tailwindcss';

@variant dark (&:where(.dark, .dark *));
```

Add `@source` for package views to your public CSS (see [Setup §1 Option B](#option-b-not-using-filament-panels)).

4. **`[x-cloak]`** — hide Alpine-controlled icons until initialized (the toggle uses `x-cloak`):

```css
[x-cloak] { display: none !important; }
```

Theme choice syncs automatically between public pages and Filament `/me` / `/portal` panels in the same browser.

## Features

### Phase 1 (Current)

- ✅ Profile page with heading
- ✅ Password page with heading
- ✅ Appearance page with heading
- ✅ Two-Factor Authentication page with heading
- ✅ User menu items helper
- ✅ Conditional Two-Factor menu item (only if Fortify 2FA enabled)

### Phase 4 (Current)

- ✅ Theme preference toggle (dark/light/system) - client-side only
- Localization preferences and the time zone map moved to `beegoodit/filament-i18n` (page "Language & region")

### Upcoming Phases

- **Phase 2**: Profile page functionality (name, email, avatar, i18n)
- **Phase 3**: Password change functionality
- **Phase 5**: Two-Factor Authentication functionality

## Customization

### Custom User Menu Items

You can customize the user menu items by manually registering them:

```php
use Filament\Navigation\MenuItem;

->userMenuItems([
    'profile' => MenuItem::make()
        ->label('My Profile')
        ->icon('heroicon-o-user')
        ->url(fn (): string => Profile::getUrl())
        ->sort(0),
    // ... other items
])
```

### Hide Navigation

To hide pages from the main navigation (they'll still be accessible via user menu):

```php
// In your page class
protected static bool $shouldRegisterNavigation = false;
```

## Requirements

- PHP 8.3–8.5 on Laravel 12 or PHP 8.3–8.6 on Laravel 13
- Filament 4.0+
- Laravel Fortify 1.31+ (installed with the package; used for two-factor authentication only)

## Troubleshooting

### Timezone Map not visible
1. **Screen Width**: The map is hidden on small screens (`md:block`). Ensure your browser window is at least 768px wide.
2. **Tailwind Sources**: Check your compiled CSS. If `md:block` exists but the map is still hidden, ensure the `@source` paths in your theme CSS correctly point to the package's `.blade.php` files.
3. **GeoJSON Data**: Open the browser console (F12). If you see `Failed to load resource: timezones-tiny.geojson`, ensure you have published the data (`php artisan vendor:publish --tag=filament-i18n-timezone-data`).
4. **JavaScript Errors**: If you see `L is not defined`, Leaflet.js failed to load from the CDN.

### Page not found or translations missing
If you're using a monorepo with path repositories, sub-dependencies like `beegoodit/filament-i18n` might not be automatically discovered.
**Fix**: Explicitly add the sub-dependency to your root `composer.json`:
```json
"require": {
    "beegoodit/filament-user-profile": "@dev",
    "beegoodit/filament-i18n": "@dev"
}
```

## License

MIT License. See [LICENSE](LICENSE) for details.

