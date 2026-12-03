<?php

namespace BeegoodIT\FilamentUserProfile\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a user's own account from the profile page. A host binds its own
 * through the config key `delete_account_using` when deleting a user means
 * more than deleting the row (data to keep or remove, rules that refuse).
 */
interface DeletesUserAccount
{
    /**
     * @throws ValidationException when the account cannot be deleted now; its first message is shown to the user
     */
    public function delete(Authenticatable $user): void;
}
