<?php

namespace App\Http\Controllers;

use App\Exceptions\TrelloException;
use App\Services\BugTrend;
use App\Services\CardFilter;
use App\Services\QaBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function index(Request $request, QaBoard $board, BugTrend $trend): View
    {
        $snapshot = $board->snapshot();
        $filters = CardFilter::fromRequest($request);

        return view('cards.index', [
            'snapshot' => $snapshot,
            'filters' => $filters,
            'cards' => $filters->apply($snapshot['cards']),
            'stats' => $filters->stats($snapshot['cards']),
            'lists' => $filters->options($snapshot['cards'], 'list_id', 'list_name'),
            'trend' => $trend->series($snapshot['cards'], $filters->period),
        ]);
    }

    public function show(Request $request, string $card, QaBoard $board): View
    {
        $filters = CardFilter::fromRequest($request);
        $source = $this->source();

        try {
            $record = $board->card($card);
        } catch (TrelloException $exception) {
            return view('cards.show', [
                'source' => 'trello',
                'error' => $exception->getMessage(),
                'filters' => $filters,
                'card' => null,
            ]);
        }

        abort_if($record === null, 404);

        return view('cards.show', [
            'source' => $source,
            'error' => null,
            'filters' => $filters,
            'card' => $record,
        ]);
    }

    private function source(): string
    {
        $key = config('services.trello.key');
        $token = config('services.trello.token');

        if (is_string($key) && $key !== '' && is_string($token) && $token !== '') {
            return 'trello';
        }

        return 'sample';
    }
}
