@extends('layouts.ledger')

@section('title', 'Edit user — Admin')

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
                    <a href="{{ route('admin.users.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">Edit credentials</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        Update name, email, role, or password for {{ $user->email }}.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('admin.users.index', absolute: false) }}"
                    class="border border-line bg-panel px-3 py-1.5 text-sm text-muted transition hover:border-ink/30 hover:text-ink"
                >
                    Back to users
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

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="edit-user-heading">
            <h1 id="edit-user-heading" class="font-serif text-2xl text-ink">{{ $user->name }}</h1>
            <p class="mt-1 text-sm text-muted">Leave password blank to keep the current password.</p>

            <form
                method="POST"
                action="{{ route('admin.users.update', $user, absolute: false) }}"
                class="mt-5 grid max-w-xl gap-4"
            >
                @csrf
                @method('PATCH')

                <div class="flex flex-col gap-1">
                    <label for="name" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        maxlength="100"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                    @error('name')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="email" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        maxlength="255"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                    @error('email')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="role" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Role</label>
                    <select
                        id="role"
                        name="role"
                        required
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="password" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">New password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                    @error('password')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="password_confirmation" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Confirm password</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        minlength="8"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button
                        type="submit"
                        class="border border-ink bg-ink px-4 py-2 text-sm text-paper transition hover:bg-panel hover:text-ink"
                    >
                        Save credentials
                    </button>
                    <a
                        href="{{ route('admin.users.index', absolute: false) }}"
                        class="border border-line bg-paper px-4 py-2 text-sm text-muted transition hover:border-ink hover:text-ink"
                    >
                        Cancel
                    </a>
                </div>
            </form>
        </section>
    </main>
@endsection
