<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (session('desk.authenticated') === true) {
            return redirect()->to(route('cards.index', absolute: false));
        }

        return view('auth.login', [
            'passwordRequired' => filled(config('desk.password')),
        ]);
    }

    public function store(StoreLoginRequest $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->put('desk.authenticated', true);

        return redirect()->intended(route('cards.index', absolute: false));
    }

    public function destroy(): RedirectResponse
    {
        session()->forget('desk.authenticated');
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->to(route('login', absolute: false));
    }
}
