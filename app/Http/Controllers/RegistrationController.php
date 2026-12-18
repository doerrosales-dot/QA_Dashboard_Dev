<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (session('desk.authenticated') === true || Auth::check()) {
            return redirect()->to(route('cards.index', absolute: false));
        }

        return view('auth.register', [
            'roleOptions' => User::requestableRoleOptions(),
        ]);
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email', 'role', 'password']);

        User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
            'status' => User::STATUS_PENDING,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        return redirect()
            ->to(route('login', absolute: false))
            ->with('status', 'Registration submitted. A QA Lead must approve your account before you can sign in.');
    }
}
