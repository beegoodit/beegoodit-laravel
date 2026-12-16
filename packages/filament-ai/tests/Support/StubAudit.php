<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * An audit row as owen-it/laravel-auditing writes it; the package itself is not installed here.
 */
final class StubAudit extends Model
{
    protected $table = 'audits';

    protected $guarded = [];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array'];
}
