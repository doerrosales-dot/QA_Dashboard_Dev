@extends('layouts.ledger')

@section('title', 'Register')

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
                    <h1 class="font-serif text-5xl leading-none tracking-tight text-[#221e1a] sm:text-6xl">Request access</h1>
                    <p class="mt-4 max-w-sm text-base leading-7 text-[#4f4942]">
                        Submit an operator registration. A QA Lead must approve your account before you can sign in.
                    </p>
                </div>
            </section>

            <section class="login-reveal login-reveal-delay w-full max-w-md border border-[#cbbfae] bg-[#fbf8f3] px-5 py-6 shadow-[0_24px_60px_rgba(34,30,26,0.16)] sm:px-7 sm:py-8">
                <h2 class="font-serif text-2xl text-[#221e1a]">Register</h2>
                <p class="mt-2 text-sm leading-6 text-[#5c554d]">
                    You cannot request the QA Lead role here. Password must be at least 8 characters.
                </p>

                <form method="POST" action="{{ route('register.store', absolute: false) }}" class="mt-6 flex flex-col gap-5">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="name" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">Name</label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            required
                            maxlength="100"
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                        >
                        @error('name')
                            <p class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="email" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            maxlength="255"
                            autocomplete="username"
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                        >
                        @error('email')
                            <p class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="role" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">Requested role</label>
                        <select
                            id="role"
                            name="role"
                            required
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                        >
                            @foreach ($roleOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', 'qa_engineer') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                        >
                        @error('password')
                            <p class="text-sm text-[#9f1239]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password_confirmation" class="text-xs font-medium uppercase tracking-[0.16em] text-[#5c554d]">Confirm password</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            class="border border-[#cbbfae] bg-[#efeae1] px-3 py-2.5 text-[#221e1a] outline-none ring-[#221e1a]/20 transition focus:ring-2"
                        >
                    </div>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center bg-[#221e1a] px-4 py-2.5 text-sm font-medium text-[#fbf8f3] transition hover:bg-[#221e1a]/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#221e1a]"
                    >
                        Submit for approval
                    </button>

                    <p class="text-base leading-7 text-[#5c554d]">
                        Already have an account?
                        <a href="{{ route('login', absolute: false) }}" class="font-semibold text-[#9a3412] underline underline-offset-2 hover:text-[#7c2d12]">Sign in</a>
                    </p>
                </form>
            </section>
        </main>
    </div>
@endsection
