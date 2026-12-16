@extends('layouts.ledger')

@section('title', 'Quality Assurance (QA) System & Pilot Plan - PlumbersStock.com')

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
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA-PS-001 · PlumbersStock.com</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        5-Layer QA System &amp; 4-Week Pilot Web Application for plumbersstock.com.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('qa-pilot.reports.post-deployment', absolute: false) }}"
                    class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper transition hover:opacity-90"
                >
                    Post-Deploy PDF
                </a>
                <a
                    href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}"
                    class="border border-line bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:border-ink/40"
                >
                    Failed Tests PDF
                </a>
                <form method="POST" action="{{ route('logout', absolute: false) }}">
                    @csrf
                    <button
                        type="submit"
                        class="border border-line bg-panel px-3 py-1.5 text-xs text-muted transition hover:border-ink/30 hover:text-ink"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </div>
        @include('partials.nav')
        @include('partials.simulation-banner')
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @include('partials.flash')

        {{-- Top Banner with Release Gate Badge --}}
        <section class="flex flex-col gap-4 border border-line bg-panel px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">PlumbersStock Lite (PSLite) · Release Gate</p>
                <h1 class="mt-1 font-serif text-2xl leading-tight text-ink sm:text-3xl">
                    Quality Assurance (QA) System &amp; Pilot Plan - PlumbersStock.com
                </h1>
            </div>

            @php
                $gateStyle = match ($computedGate) {
                    'NO-GO' => 'border-warn bg-warn/10 text-warn',
                    'CONDITIONAL' => 'border-bug bg-bug-soft text-bug',
                    default => 'border-fix bg-fix-soft text-fix',
                };
            @endphp
            <div class="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                <span class="text-[11px] font-medium uppercase tracking-[0.16em] text-muted">Computed Gate</span>
                <span class="inline-flex items-center border px-3.5 py-1.5 font-mono text-sm font-semibold tracking-wider {{ $gateStyle }}">
                    {{ $computedGate }}
                </span>
                <span class="text-xs text-muted">
                    {{ $openCritical }} Critical · {{ $openMajor }} Major · {{ $openMinor }} Minor
                </span>
            </div>
        </section>

        {{-- Sidebar + Main Module Layout --}}
        <div class="grid items-start gap-6 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="border border-line bg-panel p-3 lg:sticky lg:top-4" aria-label="QA Pilot modules">
                <p class="px-2 pb-2 text-[11px] font-medium uppercase tracking-[0.16em] text-muted">Pilot Modules</p>
                <nav class="flex gap-1 overflow-x-auto overflow-y-hidden overscroll-x-contain pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:flex-col lg:overflow-visible lg:pb-0">
                    @foreach ([
                        'overview' => '1. Dashboard & Gate',
                        'runner' => '2. Runner & Scheduler',
                        'compare' => '3. Run Comparison',
                        'defects' => '4. Defect Triage',
                        'artifacts' => '5. Artifacts & Traces',
                        'signoff' => '6. Sign-Off & Audit',
                        'alerts' => '7. Alerting & Webhooks',
                        'pilot' => '8. 4-Week Pilot & KPIs',
                        'guide' => '9. QA-PS-001 SOP',
                    ] as $key => $label)
                        <a
                            href="{{ route('qa-pilot.index', ['tab' => $key], false) }}"
                            @if ($tab === $key) aria-current="page" @endif
                            class="shrink-0 whitespace-nowrap px-3 py-2 text-sm transition lg:whitespace-normal {{ $tab === $key ? 'bg-ink font-medium text-paper' : 'text-ink hover:bg-paper' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="mt-4 border-t border-line pt-3">
                    <p class="px-2 pb-2 text-[11px] font-medium uppercase tracking-[0.16em] text-muted">Dedicated Pages</p>
                    <div class="flex flex-col gap-1.5 px-2 text-xs">
                        <a href="{{ route('diagnostics.index', absolute: false) }}" class="text-ink underline underline-offset-4">Error Diagnostics</a>
                        <a href="{{ route('triages.index', absolute: false) }}" class="text-ink underline underline-offset-4">Saved Triages</a>
                    </div>
                </div>

                <div class="mt-4 border-t border-line pt-3">
                    <p class="px-2 pb-2 text-[11px] font-medium uppercase tracking-[0.16em] text-muted">Quick Reports</p>
                    <div class="flex flex-col gap-1.5 px-2 text-xs">
                        <a href="{{ route('qa-pilot.reports.post-deployment', absolute: false) }}" class="text-ink underline underline-offset-4">post-deployment-report.pdf</a>
                        <a href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}" class="text-ink underline underline-offset-4">failed-tests-latest.pdf</a>
                        <a href="{{ route('qa-pilot.reports.markdown', absolute: false) }}" class="text-muted underline underline-offset-4 hover:text-ink">deploy-check-latest.md</a>
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-col gap-6">
                @if ($tab === 'overview')
                    @include('qa-pilot.partials.overview')
                @elseif ($tab === 'runner')
                    @include('qa-pilot.partials.runner')
                @elseif ($tab === 'compare')
                    @include('qa-pilot.partials.compare')
                @elseif ($tab === 'defects')
                    @include('qa-pilot.partials.defects')
                @elseif ($tab === 'artifacts')
                    @include('qa-pilot.partials.artifacts')
                @elseif ($tab === 'signoff')
                    @include('qa-pilot.partials.signoff')
                @elseif ($tab === 'alerts')
                    @include('qa-pilot.partials.alerts')
                @elseif ($tab === 'pilot')
                    @include('qa-pilot.partials.pilot')
                @else
                    @include('qa-pilot.partials.guide')
                @endif
            </div>
        </div>
    </main>
@endsection
