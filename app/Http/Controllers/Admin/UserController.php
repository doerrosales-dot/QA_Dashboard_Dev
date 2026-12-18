<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveRegistrationRequest;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\User;
use App\Support\DeskActor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(): View
    {
        $pendingUsers = User::query()
            ->where('status', User::STATUS_PENDING)
            ->orderByDesc('created_at')
            ->get();

        $users = User::query()
            ->where('status', '!=', User::STATUS_PENDING)
            ->orderBy('name')
            ->get();

        return view('admin.users.index', [
            'pendingUsers' => $pendingUsers,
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

        $approverId = Auth::id();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $approverId !== null ? (string) $approverId : null,
        ]);

        return redirect()
            ->to(route('admin.users.index', absolute: false))
            ->with('status', 'Registered and approved '.$user->email.'.');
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

    public function approve(ApproveRegistrationRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isPending(), 404);

        $validated = $request->safe()->only(['role']);
        $approverId = Auth::id();

        $user->forceFill([
            'role' => $validated['role'],
            'status' => User::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $approverId !== null ? (string) $approverId : null,
        ])->save();

        return redirect()
            ->to(route('admin.users.index', absolute: false))
            ->with('status', 'Approved '.$user->email.'. They can sign in now.');
    }

    public function reject(User $user): RedirectResponse
    {
        abort_unless(DeskActor::canManageUsers(), 403);
        abort_unless($user->isPending(), 404);

        $user->forceFill([
            'status' => User::STATUS_REJECTED,
            'approved_at' => null,
            'approved_by' => null,
        ])->save();

        return redirect()
            ->to(route('admin.users.index', absolute: false))
            ->with('status', 'Rejected registration for '.$user->email.'.');
    }
}
