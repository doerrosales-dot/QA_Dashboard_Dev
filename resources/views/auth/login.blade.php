@extends('layouts.ledger')

@section('title', 'Sign in')

@section('content')
    <div class="login-desk relative flex min-h-screen flex-col overflow-hidden">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_16%_10%,rgba(154,52,18,0.22),transparent_40%),radial-gradient(circle_at_86%_12%,rgba(17,94,89,0.18),transparent_34%),linear-gradient(165deg,#d9d0c2_0%,#e7dfd2_38%,#cfc4b3_100%)]"></div>
        <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,rgba(34,30,26,0.08),transparent_28%,rgba(34,30,26,0.12)_100%)]"></div>

        <main class="relative z-10 mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-10 px-4 py-12 sm:px-6 lg:flex-row lg:items-center lg:gap-16 lg:py-16">
            <section class="login-reveal flex w-full flex-col items-start gap-6 lg:max-w-md">
                <div class="login-logo overflow-hidden rounded-[1.35rem] bg-[#d8cec0] p-2 shadow-[0_18px_40px_rgba(34,30,26,0.18)] ring-1 ring-[#221e1a]/15 sm:p-2.5">
                    <img
                        src="{{ asset('images/bug-ledger-logo.jpg') }}"
                        alt="QA Dashboard logo"
                        width="320"
                        height="320"
                        class="h-24 w-24 rounded-[1rem] object-cover sm:h-32 sm:w-32"
                    >
                </div>

                <div>
                    <h1 class="font-serif text-5xl leading-none tracking-tight text-[#221e1a] sm:text-6xl">QA Dashboard</h1>
                    <p class="mt-4 max-w-sm text-base leading-7 text-[#4f4942]">
                        Sign in with your registered operator account to review bugs, triage, and release checks.
                    </p>
                </div>
            </section>

            <section class="login-reveal login-reveal-delay w-full max-w-md border border-[#cbbfae] bg-[#fbf8f3] px-5 py-6 shadow-[0_24px_60px_rgba(34,30,26,0.16)] sm:px-7 sm:py-8">
                <h2 class="font-serif text-2xl text-[#221e1a]">Sign in</h2>
                <p class="mt-2 text-sm leading-6 text-[#5c554d]">
                    @if ($deskConfigured)
                        Use the email and password from your approved registration (or an admin-created account).
                    @else
                        This desk is locked until a desk password or operator account is configured for the environment.
                    @endif
                </p>
                <p class="mt-3 text-sm leading-6 text-[#5c554d]">
                    <a href="{{ route('login.credentials-pdf', absolute: false) }}" class="font-medium text-[#221e1a] underline underline-offset-4 hover:text-[#9a3412]">
                        Download login credentials PDF
                    </a>
                    <span class="text-[#5c554d]"> — local seeded operators and shared desk password.</span>
                </p>

                @if (session('status'))
                    <p class="mt-4 border border-[#cbbfae] bg-[#efeae1] px-3 py-2 text-sm text-[#221e1a]" role="status">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('login.store', absolute: false) }}" class="mt-6 flex flex-col gap-5">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="email" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">
                            Email
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="username"
                            value="{{ old('email') }}"
                            required
                            @disabled(! $deskConfigured)
                            placeholder="you@example.com"
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2 disabled:cursor-not-allowed disabled:opacity-60"
                            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                        >
                        @error('email')
                            <p id="email-error" class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">
                            Password
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            @disabled(! $deskConfigured)
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2 disabled:cursor-not-allowed disabled:opacity-60"
                            @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        >
                        @error('password')
                            <p id="password-error" class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <label for="remember" class="flex items-center gap-2 text-sm text-[#5c554d]">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            value="1"
                            @checked(old('remember'))
                            @disabled(! $deskConfigured)
                            class="h-4 w-4 border border-[#cbbfae] bg-[#efeae1] accent-[#221e1a] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        Remember me
                    </label>

                    <button
                        type="submit"
                        @disabled(! $deskConfigured)
                        class="inline-flex items-center justify-center bg-[#221e1a] px-4 py-2.5 text-sm font-medium text-[#fbf8f3] transition hover:bg-[#221e1a]/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#221e1a] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Sign in
                    </button>

                    <p class="text-base leading-7 text-[#5c554d]">
                        Need an account?
                        <a href="{{ route('register', absolute: false) }}" class="font-semibold text-[#9a3412] underline underline-offset-2 hover:text-[#7c2d12]">Register for QA Lead approval</a>
                    </p>
                </form>

                @if ($deskConfigured && filled(config('desk.password')))
                    <details class="mt-8 border-t border-[#cbbfae] pt-6">
                        <summary class="cursor-pointer text-sm font-medium text-[#5c554d] hover:text-[#221e1a]">
                            Use shared desk password instead
                        </summary>
                        <p class="mt-2 text-sm leading-6 text-[#5c554d]">
                            Shared access does not use a registered account. Enter your name, role, and the desk password.
                        </p>

                        <form method="POST" action="{{ route('login.store', absolute: false) }}" class="mt-4 flex flex-col gap-5">
                            @csrf

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="flex flex-col gap-2">
                                    <label for="actor_name" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">
                                        Your name
                                    </label>
                                    <input
                                        id="actor_name"
                                        name="actor_name"
                                        type="text"
                                        value="{{ old('actor_name') }}"
                                        required
                                        placeholder="Your name"
                                        class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                                        @if ($errors->has('actor_name')) aria-invalid="true" aria-describedby="actor-name-error" @endif
                                    >
                                    @error('actor_name')
                                        <p id="actor-name-error" class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex flex-col gap-2">
                                    <label for="actor_role" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">
                                        Role
                                    </label>
                                    <select
                                        id="actor_role"
                                        name="actor_role"
                                        required
                                        class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                                    >
                                        <option value="">Select role</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected(old('actor_role') === $role)>{{ $role }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                <label for="shared_password" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">
                                    Desk password
                                </label>
                                <input
                                    id="shared_password"
                                    name="password"
                                    type="password"
                                    autocomplete="current-password"
                                    required
                                    class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                                >
                            </div>

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center border border-[#221e1a] bg-transparent px-4 py-2.5 text-sm font-medium text-[#221e1a] transition hover:bg-[#221e1a] hover:text-[#fbf8f3] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#221e1a]"
                            >
                                Open with shared password
                            </button>
                        </form>
                    </details>
                @endif
            </section>
        </main>
    </div>
@endsection
