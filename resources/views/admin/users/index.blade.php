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
                        View registered operator accounts and edit credentials.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm text-muted">
                    {{ $users->count() }} {{ $users->count() === 1 ? 'user' : 'users' }}
                </p>
                <a
                    href="{{ route('admin.users.create', absolute: false) }}"
                    class="border border-ink bg-ink px-3 py-1.5 text-sm text-paper transition hover:bg-panel hover:text-ink"
                >
                    Register user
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

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="users-heading">
            <div class="flex flex-col gap-1">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Operators</p>
                <h1 id="users-heading" class="font-serif text-2xl text-ink">Registered users</h1>
                <p class="text-sm text-muted">
                    Available when your desk role is QA Lead or Ops Approver (operator account or shared desk password).
                </p>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-line text-xs font-medium uppercase tracking-[0.14em] text-muted">
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Email</th>
                            <th class="py-2 pr-4 font-medium">Role</th>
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
                                <td colspan="5" class="py-8 text-sm text-muted">
                                    No registered users yet. Seed operators or register a new account.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
@endsection
