<?php

namespace BeegoodIT\FilamentUserProfile\Support;

use BeegoodIT\FilamentUserProfile\Contracts\DeletesUserAccount;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The default: deletes the user's row, as the profile page always did.
 */
class DeleteUserModel implements DeletesUserAccount
{
    public function delete(Authenticatable $user): void
    {
        if ($user instanceof Model) {
            $user->delete();
        }
    }
}
