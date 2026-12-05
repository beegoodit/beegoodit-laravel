<?php

namespace BeegoodIT\FilamentUserAvatar\Models\Concerns;

use BeegoodIT\LaravelFileStorage\Models\Concerns\HasStoredFiles;
use BeegoodIT\LaravelInitialsAvatar\Contracts\HasAvatarColour;
use BeegoodIT\LaravelInitialsAvatar\Initials;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;

trait HasAvatar
{
    use HasStoredFiles;

    /**
     * Get the public URL to the user's avatar, or null if none.
     * Uses the HasStoredFiles trait's getFileUrl method.
     */
    public function getAvatarUrl(): ?string
    {
        return $this->getFileUrl($this->avatar ?? null);
    }

    /**
     * The avatar for Filament: the uploaded one, otherwise initials drawn by the app
     * (`laravel-initials-avatar`). No name goes to an outside service. The colour comes
     * from the name, or from the model's own colour if it implements `HasAvatarColour`.
     */
    public function getFilamentAvatarUrl(): ?string
    {
        $avatarUrl = $this->getAvatarUrl();

        if ($avatarUrl) {
            return $avatarUrl;
        }

        $colour = $this instanceof HasAvatarColour ? $this->avatarColour() : null;

        return InitialsAvatar::for((string) ($this->name ?? ''), $colour)->dataUri();
    }

    /**
     * Get the user's initials for fallback display.
     */
    public function initials(): string
    {
        return Initials::from((string) ($this->name ?? ''));
    }
}
