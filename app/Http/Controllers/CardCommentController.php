<?php

namespace App\Http\Controllers;

use App\Exceptions\TrelloException;
use App\Http\Requests\StoreCardCommentRequest;
use App\Services\QaBoard;
use Illuminate\Http\RedirectResponse;

class CardCommentController extends Controller
{
    public function store(StoreCardCommentRequest $request, string $card, QaBoard $board): RedirectResponse
    {
        $show = route('cards.show', ['card' => $card], false);

        if (preg_match('/^[a-f0-9]{8,24}$/i', $card) !== 1) {
            return redirect()
                ->to($show)
                ->withErrors([
                    'comment' => 'Comments can only be posted on live Trello cards.',
                ]);
        }

        try {
            $board->addComment($card, $request->text());
        } catch (TrelloException $exception) {
            return redirect()
                ->to($show)
                ->withInput()
                ->withErrors([
                    'comment' => $exception->getMessage(),
                ]);
        }

        return redirect()
            ->to($show)
            ->with('status', 'Comment posted to Trello.');
    }
}
