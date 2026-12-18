@extends('layouts.ledger')

@section('title', 'Admin — Users')

@section('content')
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 px-4 py-5 sm:px-6 md:flex-row md:items-end md:justify-between">
            <div class="flex max-w-xl items-start gap-4">
                <a href="{{ route('cards.index', absolute: false) }}" class="shrink-0" aria-label="QA Dashboard home">
                    <img
                        src="{{ asset('images/bug-ledger-mark.svg') }}"
                        alt=""
                        width="56"
                        height="56"
                        class="h-14 w-14"
                    >
                </a>
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">Admin panel</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        Approve registrations and manage operator credentials. QA Lead only.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm text-muted">
                    {{ $pendingUsers->count() }} pending · {{ $users->count() }} {{ $users->count() === 1 ? 'account' : 'accounts' }}
                </p>
                <a
                    href="{{ route('admin.users.create', absolute: false) }}"
                    class="border border-ink bg-ink px-3 py-1.5 text-sm text-paper transition hover:bg-panel hover:text-ink"
                >
                    Create user
                </a>
                <form method="POST" action="{{ route('logout', absolute: false) }}">
                    @csrf
                    <button
                        type="submit"
                        class="border border-line bg-panel px-3 py-1.5 text-sm text-muted transition hover:border-ink/30 hover:text-ink"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </div>
        @include('partials.nav')
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @include('partials.flash')

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="pending-heading">
            <div class="flex flex-col gap-1">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Approvals</p>
                <h1 id="pending-heading" class="font-serif text-2xl text-ink">Pending registrations</h1>
                <p class="text-sm text-muted">
                    Public registrations from `/register` wait here until you approve or reject them.
                </p>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs font-medium uppercase tracking-[0.14em] text-muted">
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Email</th>
                            <th class="py-2 pr-4 font-medium">Requested role</th>
                            <th class="py-2 pr-4 font-medium">Submitted</th>
                            <th class="py-2 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingUsers as $user)
                            <tr class="border-b border-line/70 align-top">
                                <td class="py-3 pr-4 text-ink">{{ $user->name }}</td>
                                <td class="py-3 pr-4 font-mono text-xs text-ink">{{ $user->email }}</td>
                                <td class="py-3 pr-4 text-muted">{{ $roleOptions[$user->role] ?? $user->role }}</td>
                                <td class="py-3 pr-4 text-muted">
                                    {{ $user->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—' }}
                                </td>
                                <td class="py-3">
                                    <div class="flex flex-wrap items-end gap-2">
                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.approve', $user, absolute: false) }}"
                                            class="flex flex-wrap items-end gap-2"
                                        >
                                            @csrf
                                            <div class="flex flex-col gap-1">
                                                <label for="approve-role-{{ $user->id }}" class="text-[10px] uppercase tracking-[0.12em] text-muted">Assign role</label>
                                                <select
                                                    id="approve-role-{{ $user->id }}"
                                                    name="role"
                                                    class="border border-line bg-paper px-2 py-1 text-xs text-ink"
                                                >
                                                    @foreach ($roleOptions as $value => $label)
                                                        <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button
                                                type="submit"
                                                class="border border-ink bg-ink px-2.5 py-1 text-xs text-paper transition hover:bg-panel hover:text-ink"
                                            >
                                                Approve
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.reject', $user, absolute: false) }}">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="border border-line bg-paper px-2.5 py-1 text-xs text-warn transition hover:border-warn"
                                            >
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-sm text-muted">
                                    No pending registrations.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="users-heading">
            <div class="flex flex-col gap-1">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Operators</p>
                <h2 id="users-heading" class="font-serif text-2xl text-ink">Approved &amp; rejected accounts</h2>
                <p class="text-sm text-muted">
                    Edit credentials for approved operators. Rejected accounts cannot sign in until re-created or updated.
                </p>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs font-medium uppercase tracking-[0.14em] text-muted">
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Email</th>
                            <th class="py-2 pr-4 font-medium">Role</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 pr-4 font-medium">Created</th>
                            <th class="py-2 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr class="border-b border-line/70 align-top">
                                <td class="py-3 pr-4 text-ink">{{ $user->name }}</td>
                                <td class="py-3 pr-4 font-mono text-xs text-ink">{{ $user->email }}</td>
                                <td class="py-3 pr-4 text-muted">{{ $roleOptions[$user->role] ?? $user->role }}</td>
                                <td class="py-3 pr-4 text-muted">{{ $user->statusLabel() }}</td>
                                <td class="py-3 pr-4 text-muted">
                                    {{ $user->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—' }}
                                </td>
                                <td class="py-3">
                                    <a
                                        href="{{ route('admin.users.edit', $user, absolute: false) }}"
                                        class="border border-line bg-paper px-2.5 py-1 text-xs text-ink transition hover:border-ink"
                                    >
                                        Edit credentials
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-sm text-muted">
                                    No approved or rejected accounts yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
@endsection
