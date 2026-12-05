<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Filament;

use BeegoodIT\LaravelInitialsAvatar\Contracts\HasAvatarColour;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The default avatar of a Filament panel (4 or 5), drawn by the app instead of fetched from
 * ui-avatars.com, Filament's built-in default:
 * `$panel->defaultAvatarProvider(InitialsAvatarProvider::class)`.
 */
final class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $colour = $record instanceof HasAvatarColour ? $record->avatarColour() : null;

        return InitialsAvatar::for(Filament::getNameForDefaultAvatar($record), $colour)->dataUri();
    }
}
