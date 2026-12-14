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
        $filters = CardFilter::fromRequest($request, scope: 'bugs');
        $scopedCards = $filters->scopeCards($snapshot['cards']);

        return view('cards.index', [
            'snapshot' => $snapshot,
            'filters' => $filters,
            'cards' => $filters->apply($snapshot['cards']),
            'stats' => $filters->stats($scopedCards),
            'lists' => $filters->options($scopedCards, 'list_id', 'list_name'),
            'trend' => $trend->series($scopedCards, $filters->period),
        ]);
    }

    public function show(Request $request, string $card, QaBoard $board): View
    {
        $scope = $request->string('from')->toString() === 'projects' ? 'projects' : 'bugs';
        $filters = CardFilter::fromRequest($request, scope: $scope);
        $source = $this->source();

        $syncReturn = $scope === 'projects' ? 'projects' : 'cards';
        $deskCopy = $scope === 'projects'
            ? 'Project cards on the DevdenPH Scrum Board (Type: Marketplaces, PS & SWP, or GO Green — excluding bugs).'
            : null;

        try {
            $record = $board->card($card);
        } catch (TrelloException $exception) {
            return view('cards.show', [
                'source' => 'trello',
                'error' => $exception->getMessage(),
                'filters' => $filters,
                'card' => null,
                'syncReturn' => $syncReturn,
                'deskCopy' => $deskCopy,
            ]);
        }

        abort_if($record === null, 404);

        if ($scope === 'projects' && is_string($record['board_name'] ?? null) && $record['board_name'] !== '') {
            $deskCopy = 'Project cards on '.$record['board_name'].' (Type: Marketplaces, PS & SWP, or GO Green — excluding bugs).';
        }

        return view('cards.show', [
            'source' => $source,
            'error' => null,
            'filters' => $filters,
            'card' => $record,
            'syncReturn' => $syncReturn,
            'deskCopy' => $deskCopy,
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
