<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * A record the AI may change, with a cast whose stored form differs from its value.
 */
class StubNote extends Model
{
    protected $table = 'stub_notes';

    protected $guarded = [];

    protected $casts = ['tags' => 'array'];
}
