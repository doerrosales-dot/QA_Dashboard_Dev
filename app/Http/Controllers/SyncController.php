<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSyncRequest;
use App\Services\QaBoard;
use Illuminate\Http\RedirectResponse;

class SyncController extends Controller
{
    public function store(StoreSyncRequest $request, QaBoard $board): RedirectResponse
    {
        $board->forget();

        return redirect()->to($request->nextUrl());
    }
}
