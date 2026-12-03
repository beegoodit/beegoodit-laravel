<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registration
    |--------------------------------------------------------------------------
    |
    | When enabled, users will be able to register through the /register route.
    | This is disabled by default to avoid accidental registration prompts
    | in apps that don't want it.
    |
    */

    'registration' => false,

    /*
    |--------------------------------------------------------------------------
    | Sign-in methods
    |--------------------------------------------------------------------------
    |
    | Members of this list are offered on /me/login. The first member is the
    | form people see; each later member is a link that swaps the form.
    | Allowed values: "password", "email_code". Unknown values are ignored.
    | An empty list falls back to password so a bad config cannot lock sign-in.
    | email_code creates an account only when registration is true, and only
    | after the code is accepted. The code mail uses the host mailer and is
    | not queued. Code sign-up stores a null password, so users.password must
    | be nullable (same requirement as Discord sign-in).
    |
    */

    'sign_in_methods' => ['password'],

    /*
    |--------------------------------------------------------------------------
    | Email verification
    |--------------------------------------------------------------------------
    |
    | When enabled, the me panel will require email verification. Users must
    | verify their email after registration before accessing protected routes.
    |
    */

    'email_verification' => false,

    /*
    |--------------------------------------------------------------------------
    | Password reset
    |--------------------------------------------------------------------------
    |
    | When enabled, /me/login shows "Forgot password?" and the me panel gets
    | Filament's pages to request a reset link and to set a new password.
    | The reset email uses the host mailer, so the host needs working mail.
    | Off by default, like registration.
    |
    */

    'password_reset' => false,

    /*
    |--------------------------------------------------------------------------
    | Email change verification
    |--------------------------------------------------------------------------
    |
    | When enabled, a new email address entered on the profile page is only
    | taken over once its owner opens the link sent to it; the old address
    | gets a notice with a link to block the change. Recommended together
    | with password_reset: otherwise a stolen session can change the address
    | and then reset the password. Off by default.
    |
    */

    'email_change_verification' => false,

    /*
    |--------------------------------------------------------------------------
    | Account deletion
    |--------------------------------------------------------------------------
    |
    | account_deletion: whether the profile page offers "Delete account".
    | delete_account_using: a class implementing
    | BeegoodIT\FilamentUserProfile\Contracts\DeletesUserAccount that deletes
    | the account the host's way (data to keep or remove, rules that refuse
    | with a ValidationException). Empty: the user's row is deleted.
    |
    */

    'account_deletion' => true,

    'delete_account_using' => null,

    /*
    |--------------------------------------------------------------------------
    | Tenant panel id
    |--------------------------------------------------------------------------
    |
    | Filament panel id for the tenant app (not /me). Used for:
    | “Back to Team Dashboard”, shared vite theme on /me, OAuth redirect
    | route names, and 2FA challenge logout when those routes live on the
    | tenant panel. Default `portal` keeps older hosts working. Octake sets
    | this to `teams`.
    |
    */

    'tenant_panel_id' => 'portal',

    /*
    |--------------------------------------------------------------------------
    | Tenant panel Vite theme
    |--------------------------------------------------------------------------
    |
    | CSS entry shared by /me and the tenant panel. Prefer matching the Filament
    | convention: resources/css/filament/{tenant_panel_id}/theme.css
    |
    */

    'tenant_panel_vite_theme' => 'resources/css/filament/portal/theme.css',

    /*
    |--------------------------------------------------------------------------
    | Configure /me panel
    |--------------------------------------------------------------------------
    |
    | Optional callable receiving the Filament Panel for /me after the package
    | defaults are applied. Host apps can register extra pages, plugins, and
    | resources (e.g. Facts / Connections on Octake).
    |
    | Signature: function (\Filament\Panel $panel): \Filament\Panel
    |
    */

    'configure_panel' => null,

];
