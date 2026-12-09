<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps\Tests\Fixtures;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User;

/**
 * A host's user with a UUID key, in its own table.
 */
class UuidUser extends User
{
    use HasUuids;

    protected $table = 'members';

    protected $guarded = [];
}
