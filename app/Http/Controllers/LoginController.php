<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoginRequest;
use App\Models\QaAuditLog;
use App\Models\User;
use App\Support\DeskActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (session('desk.authenticated') === true || Auth::check()) {
            return redirect()->to(route('cards.index', absolute: false));
        }

        return view('auth.login', [
            'deskConfigured' => filled(config('desk.password')) || User::query()->exists(),
            'roles' => QaAuditLog::ROLES,
            'operatorsExist' => User::query()->whereNotNull('role')->exists(),
        ]);
    }

    public function store(StoreLoginRequest $request): RedirectResponse
    {
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user instanceof User) {
            DeskActor::fromUser($user);
        } else {
            DeskActor::remember(
                (string) $request->input('actor_name'),
                (string) $request->input('actor_role'),
            );
        }

        return redirect()->intended(route('cards.index', absolute: false));
    }

    public function destroy(): RedirectResponse
    {
        Auth::logout();
        DeskActor::forget();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->to(route('login', absolute: false));
    }
}
