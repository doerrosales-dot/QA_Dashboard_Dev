<?php

namespace App\Http\Controllers;

use App\Services\CardFilter;
use App\Services\QaBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request, QaBoard $board): View
    {
        $snapshot = $board->snapshot();
        $filters = CardFilter::fromRequest($request, scope: 'projects');
        $scopedCards = $filters->scopeCards($snapshot['cards']);

        return view('projects.index', [
            'snapshot' => $snapshot,
            'filters' => $filters,
            'cards' => $filters->apply($snapshot['cards']),
            'stats' => $filters->stats($scopedCards),
            'lists' => $filters->options($scopedCards, 'list_id', 'list_name'),
        ]);
    }
}
