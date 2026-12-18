<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use Illuminate\Http\Client\RequestException;
use Throwable;

class ProviderErrorPresenter
{
    public function present(Throwable $exception): string
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof RequestException && $cause->response->status() === 404) {
                return __('filament-ai::ai.chat.errors.unknown_model');
            }
        }

        $message = trim($exception->getMessage());

        if ($message === '') {
            return __('filament-ai::ai.chat.errors.generic');
        }

        return $message;
    }
}
