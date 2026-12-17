<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\User;
use App\Support\DeskActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'roleOptions' => User::roleOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roleOptions' => User::roleOptions(),
        ]);
    }

    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email', 'role', 'password']);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        return redirect()
            ->to(route('admin.users.index', absolute: false))
            ->with('status', 'Registered '.$user->email.'.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roleOptions' => User::roleOptions(),
        ]);
    }

    public function update(UpdateAdminUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->safe()->only(['name', 'email', 'role', 'password']);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($user->id === session('desk.user_id')) {
            DeskActor::fromUser($user->fresh());
        }

        return redirect()
            ->to(route('admin.users.index', absolute: false))
            ->with('status', 'Updated credentials for '.$user->email.'.');
    }
}
