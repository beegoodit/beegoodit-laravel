<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use Illuminate\Support\Facades\Cache;

class ChatTurnCancellation
{
    /**
     * Starts a turn. A stop that the same person sent before the server got here (a slow upload) counts.
     */
    public function begin(string $turnId, int|string $userId): void
    {
        $turn = ['user_id' => $userId, 'stop' => false];

        // Only if there is none yet, in one step: a stop arriving now is not overwritten.
        if (Cache::add($this->key($turnId), $turn, now()->addMinutes(30))) {
            return;
        }

        $turn['stop'] = $this->belongsTo(Cache::get($this->key($turnId)), $userId) && $this->shouldStop($turnId);
        Cache::put($this->key($turnId), $turn, now()->addMinutes(30));
    }

    public function requestStop(string $turnId, int|string $userId): bool
    {
        $payload = Cache::get($this->key($turnId));

        if ($payload !== null && ! $this->belongsTo($payload, $userId)) {
            return false;
        }

        // Without a turn yet it waits for one, but not for long: the message may never arrive.
        Cache::put(
            $this->key($turnId),
            ['user_id' => $userId, 'stop' => true],
            now()->addMinutes($payload === null ? 5 : 30),
        );

        return true;
    }

    public function shouldStop(string $turnId): bool
    {
        $payload = Cache::get($this->key($turnId));

        return is_array($payload) && ($payload['stop'] ?? false) === true;
    }

    public function forget(string $turnId): void
    {
        Cache::forget($this->key($turnId));
    }

    private function belongsTo(mixed $payload, int|string $userId): bool
    {
        return is_array($payload) && (string) ($payload['user_id'] ?? '') === (string) $userId;
    }

    protected function key(string $turnId): string
    {
        return 'filament-ai:turn:'.$turnId;
    }
}
