<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSyncRequest;
use App\Services\QaBoard;
use App\Services\TrelloClient;
use Illuminate\Http\RedirectResponse;

class SyncController extends Controller
{
    public function store(StoreSyncRequest $request, QaBoard $board, TrelloClient $trello): RedirectResponse
    {
        if (! $trello->configured()) {
            return redirect()
                ->to($request->nextUrl())
                ->withErrors([
                    'sync' => 'Trello key and token are not available to this deployment yet. Check Apps > App Secrets, then open the desk in its own browser tab and sync again.',
                ]);
        }

        $board->forget();

        $message = $request->validated('return') === 'projects'
            ? 'Synced. Fresh project cards (by Type) are loading from the board.'
            : 'Synced. Fresh bug and bugfix cards are loading from the board.';

        return redirect()
            ->to($request->nextUrl())
            ->with('status', $message);
    }
}
