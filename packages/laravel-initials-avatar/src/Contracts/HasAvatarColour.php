<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Contracts;

/**
 * A model with a colour of its own (for example a Team's `primary_color`); its initials
 * avatar uses that colour instead of one chosen by its name.
 */
interface HasAvatarColour
{
    public function avatarColour(): ?string;
}
