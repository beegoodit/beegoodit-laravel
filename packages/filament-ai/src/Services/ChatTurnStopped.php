<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use RuntimeException;

/**
 * Thrown into a running answer when the person stops it, so laravel/ai stores the steps that were done by then.
 */
class ChatTurnStopped extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Stopped by the person.');
    }
}
