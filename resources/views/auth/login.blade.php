@extends('layouts.ledger')

@section('title', 'Sign in')

@section('content')
    <div class="relative flex min-h-screen flex-col overflow-hidden">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_18%_12%,rgba(154,52,18,0.14),transparent_42%),radial-gradient(circle_at_88%_8%,rgba(17,94,89,0.12),transparent_36%),linear-gradient(180deg,#efeae1_0%,#f7f3ec_48%,#ebe4d8_100%)]"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-[linear-gradient(90deg,transparent,rgba(34,30,26,0.04),transparent)]"></div>

        <main class="relative z-10 mx-auto flex w-full max-w-5xl flex-1 flex-col justify-center gap-10 px-4 py-12 sm:px-6 lg:flex-row lg:items-center lg:gap-16 lg:py-16">
            <section class="login-reveal flex w-full flex-col items-start gap-6 lg:max-w-md">
                <img
                    src="{{ asset('images/bug-ledger-logo.jpg') }}"
                    alt="Bug Ledger logo"
                    width="320"
                    height="320"
                    class="login-logo h-28 w-28 rounded-[1.35rem] object-cover shadow-[0_18px_40px_rgba(34,30,26,0.12)] ring-1 ring-ink/10 sm:h-36 sm:w-36"
                >

                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.2em] text-muted">QA desk</p>
                    <h1 class="mt-3 font-serif text-5xl leading-none tracking-tight text-ink sm:text-6xl">Bug Ledger</h1>
                    <p class="mt-4 max-w-sm text-base leading-7 text-muted">
                        Sign in to review open bug and bugfix cards on the pinned Trello board.
                    </p>
                </div>
            </section>

            <section class="login-reveal login-reveal-delay w-full max-w-md border border-line bg-panel/90 px-5 py-6 shadow-[0_24px_60px_rgba(34,30,26,0.08)] backdrop-blur-sm sm:px-7 sm:py-8">
                <h2 class="font-serif text-2xl text-ink">Enter the desk</h2>
                <p class="mt-2 text-sm leading-6 text-muted">
                    @if ($passwordRequired)
                        Use the shared desk password for this environment.
                    @else
                        No desk password is set yet. Continue to open the board.
                    @endif
                </p>

                <form method="POST" action="{{ route('login.store', absolute: false) }}" class="mt-6 flex flex-col gap-5">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">
                            Password
                            @unless ($passwordRequired)
                                <span class="normal-case tracking-normal text-muted/80">(optional)</span>
                            @endunless
                        </label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            @if ($passwordRequired) required @endif
                            class="border border-line bg-paper px-3 py-2.5 text-ink outline-none ring-ink/20 transition focus:ring-2"
                            @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        >
                        @error('password')
                            <p id="password-error" class="text-sm text-warn" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center bg-ink px-4 py-2.5 text-sm font-medium text-paper transition hover:bg-ink/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                        Open Bug Ledger
                    </button>
                </form>
            </section>
        </main>
    </div>
@endsection
