<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Http\Controllers;

use BeegoodIT\FilamentAi\Services\ChatTurnCancellation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Stop in the chat. Not a Livewire call: that would wait for the answer it is to stop (Livewire 3), or
 * bring back the page from before the question when it ends after the answer (Livewire 4).
 */
final class StopAnswerController
{
    public function __invoke(Request $request, ChatTurnCancellation $cancellation): Response
    {
        $request->validate(['turn' => ['required', 'uuid']]);
        $user = $request->user();
        abort_if($user === null, 403);

        $cancellation->requestStop($request->string('turn')->toString(), $user->getAuthIdentifier());

        return response()->noContent();
    }
}
