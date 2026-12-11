<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoardRequest;
use App\Services\QaBoard;
use Illuminate\Http\RedirectResponse;

class BoardController extends Controller
{
    public function store(StoreBoardRequest $request, QaBoard $board): RedirectResponse
    {
        session(['trello.board_id' => $request->boardId()]);
        $board->forget();

        return redirect()->to(route('cards.index', absolute: false));
    }
}
