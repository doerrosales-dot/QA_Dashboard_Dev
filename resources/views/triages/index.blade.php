@extends('layouts.ledger')

@section('title', 'Saved Triages')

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
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA-PS-001 · Saved Triage Records</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        All saved defect triages stored in the local database, ordered by most recently updated.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('qa-pilot.index', ['tab' => 'defects'], false) }}"
                    class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper transition hover:opacity-90"
                >
                    Open Triage Editor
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
                        class="border border-line bg-panel px-3 py-1.5 text-xs font-medium text-muted transition hover:border-ink/40 hover:text-ink"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </div>
        @include('partials.nav')
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
        @include('partials.flash')

        {{-- Summary KPI strip --}}
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" aria-label="Triage summary">
            <div class="border border-line bg-panel px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Total Saved</p>
                <p class="mt-1 font-serif text-3xl text-ink">{{ $counts['total'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Open Critical</p>
                <p class="mt-1 font-serif text-3xl text-warn">{{ $counts['critical'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Open Major</p>
                <p class="mt-1 font-serif text-3xl text-bug">{{ $counts['major'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Open Minor</p>
                <p class="mt-1 font-serif text-3xl text-ink">{{ $counts['minor'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Verified Closed</p>
                <p class="mt-1 font-serif text-3xl text-fix">{{ $counts['closed'] }}</p>
            </div>
        </section>

        {{-- Filters --}}
        <section class="mt-6 border border-line bg-panel px-5 py-4" aria-label="Filter saved triages">
            <form method="GET" action="{{ route('triages.index', absolute: false) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="triage-search" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Search</label>
                    <input
                        id="triage-search"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Code, title, URL, root cause..."
                        class="mt-1 w-full border border-line bg-paper px-2.5 py-1.5 text-xs text-ink"
                    >
                </div>

                <div>
                    <label for="filter-severity" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Severity</label>
                    <select id="filter-severity" name="severity" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All severities</option>
                        @foreach (\App\Models\QaDefect::SEVERITIES as $sev)
                            <option value="{{ $sev }}" @selected($filters['severity'] === $sev)>{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-ownership" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Ownership</label>
                    <select id="filter-ownership" name="ownership" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All owners</option>
                        @foreach (\App\Models\QaDefect::OWNERSHIPS as $own)
                            <option value="{{ $own }}" @selected($filters['ownership'] === $own)>{{ $own }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Status</label>
                    <select id="filter-status" name="status" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All statuses</option>
                        @foreach (\App\Models\QaDefect::STATUSES as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 cursor-pointer border border-ink bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-ink hover:text-paper"
                    >
                        Filter
                    </button>
                    @if (array_filter($filters))
                        <a
                            href="{{ route('triages.index', absolute: false) }}"
                            class="border border-line bg-paper px-3 py-1.5 text-xs text-muted transition hover:border-ink/40 hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Saved Triages List --}}
        <section class="mt-6 border border-line bg-panel px-5 py-5" aria-labelledby="saved-triages-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h1 id="saved-triages-heading" class="font-serif text-2xl text-ink">Saved Triages</h1>
                <p class="text-xs text-muted">
                    Showing {{ $triages->count() }} of {{ $counts['total'] }} records
                </p>
            </div>

            @if ($triages->isEmpty())
                <div class="mt-5 border border-dashed border-line bg-paper px-4 py-8 text-center">
                    @if ($counts['total'] === 0)
                        <p class="text-sm text-ink">No saved triages yet.</p>
                        <p class="mt-1 text-xs text-muted">
                            Add a defect in the
                            <a href="{{ route('qa-pilot.index', ['tab' => 'defects'], false) }}" class="underline hover:text-ink">QA System Pilot</a>
                            to start tracking triage records here.
                        </p>
                    @else
                        <p class="text-sm text-ink">No saved triages match the current filter.</p>
                        <p class="mt-1 text-xs text-muted">
                            <a href="{{ route('triages.index', absolute: false) }}" class="underline hover:text-ink">Clear filters</a>
                            or adjust severity, ownership, or status above.
                        </p>
                    @endif
                </div>
            @else
                <div class="mt-5 flex flex-col gap-4">
                    @foreach ($triages as $triage)
                        <article class="border border-line bg-paper p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-ink">{{ $triage->code }}</span>
                                        <span class="border border-line bg-panel px-2 py-0.5 text-[11px] uppercase text-muted">{{ $triage->environment }}</span>
                                        <span class="border border-line bg-panel px-2 py-0.5 text-[11px] text-muted">{{ $triage->suite }}</span>
                                        @if ($triage->http_status)
                                            <span class="font-mono text-[11px] text-muted">HTTP {{ $triage->http_status }}</span>
                                        @endif
                                        @if ($triage->cloudflare_flagged)
                                            <span class="bg-bug-soft px-2 py-0.5 text-[11px] font-medium text-bug">Cloudflare Flagged</span>
                                        @endif
                                    </div>
                                    <h2 class="mt-1.5 font-serif text-lg text-ink">{{ $triage->title }}</h2>
                                    <p class="mt-0.5 break-all font-mono text-xs text-muted">{{ $triage->url }}</p>
                                </div>

                                <div class="flex flex-col items-end gap-1 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 font-medium {{ $triage->severity === 'Critical' ? 'bg-warn/15 text-warn' : ($triage->severity === 'Major' ? 'bg-bug-soft text-bug' : 'border border-line bg-panel text-muted') }}">
                                            {{ $triage->severity }}
                                        </span>
                                        <span class="border border-line bg-panel px-2 py-0.5 font-medium text-ink">
                                            {{ $triage->status }}
                                        </span>
                                    </div>
                                    <span class="text-[11px] text-muted">Owner: {{ $triage->ownership }}</span>
                                    <span class="text-[11px] text-muted">SLA: {{ $triage->slaLabel() }}</span>
                                </div>
                            </div>

                            <dl class="mt-3 grid gap-3 border-t border-line pt-3 text-xs sm:grid-cols-2">
                                <div>
                                    <dt class="uppercase tracking-[0.12em] text-muted">Root Cause</dt>
                                    <dd class="mt-0.5 text-ink">{{ $triage->root_cause ?: 'Not recorded yet.' }}</dd>
                                </div>
                                <div>
                                    <dt class="uppercase tracking-[0.12em] text-muted">Recommended Fix</dt>
                                    <dd class="mt-0.5 text-ink">{{ $triage->recommended_fix ?: 'Not recorded yet.' }}</dd>
                                </div>
                            </dl>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-[11px] text-muted">
                                <span>Last saved: {{ \App\Support\ChinaTime::format($triage->updated_at) }}</span>
                                <div class="flex items-center gap-3">
                                    <a
                                        href="{{ route('qa-pilot.index', ['tab' => 'defects'], false) }}"
                                        class="font-medium text-ink underline-offset-2 hover:underline"
                                    >
                                        Edit Triage
                                    </a>
                                    <a
                                        href="{{ route('diagnostics.index', absolute: false) }}"
                                        class="font-medium text-ink underline-offset-2 hover:underline"
                                    >
                                        View Diagnostics
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
@endsection
