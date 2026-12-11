@extends('layouts.ledger')

@section('title', 'Error Diagnostics — QA Dashboard')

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
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA-PS-001 · Compiled Error Analysis</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        Every compiled failure paired with business rule traceability, steps to replicate, probable root cause, engineering fix, stack trace, and annotated screenshot.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}"
                    class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper transition hover:opacity-90"
                >
                    Export Compiled PDF
                </a>
                <a
                    href="{{ route('qa-pilot.index', ['tab' => 'defects'], false) }}"
                    class="border border-line bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:border-ink/40"
                >
                    Open Triage Queue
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
        @if (session('status'))
            <div class="mb-5 border border-fix/40 bg-fix-soft px-4 py-3 text-sm text-fix" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 border border-warn/40 bg-warn/10 px-4 py-3 text-sm text-warn" role="alert">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ownership Breakdown --}}
        <section class="border border-line bg-panel px-5 py-5" aria-labelledby="diagnostics-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 id="diagnostics-heading" class="font-serif text-2xl text-ink">Error Diagnostics, Possible Causes &amp; Recommended Fixes</h1>
                    <p class="mt-1 text-xs text-muted">Active compiled errors grouped by engineering ownership.</p>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-px overflow-hidden border border-line bg-line sm:grid-cols-4">
                <div class="bg-paper px-4 py-3">
                    <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Active Errors</dt>
                    <dd class="mt-1 font-serif text-2xl text-ink">{{ $activeCount }}</dd>
                </div>
                @foreach ($byOwnership as $owner => $count)
                    <div class="bg-paper px-4 py-3">
                        <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">{{ $owner }}</dt>
                        <dd class="mt-1 font-serif text-2xl text-ink">{{ $count }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Filters --}}
            <form method="GET" action="{{ route('diagnostics.index', absolute: false) }}" class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
                <div class="lg:col-span-2">
                    <label for="diag-search" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Search</label>
                    <input
                        id="diag-search"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Code, BR ID, title, cause, steps..."
                        class="mt-1 w-full border border-line bg-paper px-2.5 py-1.5 text-xs text-ink"
                    >
                </div>

                <div>
                    <label for="diag-severity" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Severity</label>
                    <select id="diag-severity" name="severity" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All severities</option>
                        @foreach (\App\Models\QaDefect::SEVERITIES as $sev)
                            <option value="{{ $sev }}" @selected($filters['severity'] === $sev)>{{ $sev }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="diag-ownership" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Ownership</label>
                    <select id="diag-ownership" name="ownership" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All owners</option>
                        @foreach (\App\Models\QaDefect::OWNERSHIPS as $own)
                            <option value="{{ $own }}" @selected($filters['ownership'] === $own)>{{ $own }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="diag-env" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Environment</label>
                    <select id="diag-env" name="environment" class="mt-1 w-full border border-line bg-paper px-2 py-1.5 text-xs text-ink">
                        <option value="">All environments</option>
                        <option value="local" @selected($filters['environment'] === 'local')>Local</option>
                        <option value="dev" @selected($filters['environment'] === 'dev')>Dev / Staging</option>
                        <option value="live" @selected($filters['environment'] === 'live')>Live</option>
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
                            href="{{ route('diagnostics.index', absolute: false) }}"
                            class="border border-line bg-paper px-3 py-1.5 text-xs text-muted transition hover:border-ink/40 hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Compiled Error Cards --}}
        <section class="mt-6 flex flex-col gap-5" aria-label="Compiled error diagnostic cards">
            @forelse ($defects as $defect)
                @php
                    $shotUrl = $defect->screenshotUrl();
                    $sevClass = match ($defect->severity) {
                        'Critical' => 'bg-warn/15 text-warn border-warn/30',
                        'Major' => 'bg-bug-soft text-bug border-bug/30',
                        default => 'bg-paper text-muted border-line',
                    };
                @endphp

                <article class="border border-line bg-panel p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="border px-2 py-0.5 font-mono text-xs font-semibold {{ $sevClass }}">{{ $defect->severity }}</span>
                                <span class="font-mono text-xs font-semibold text-ink">{{ $defect->code }}</span>
                                @if ($defect->business_rule_id)
                                    <span class="border border-ink/30 bg-paper px-2 py-0.5 font-mono text-[11px] font-medium text-ink">{{ $defect->business_rule_id }}</span>
                                @endif
                                <span class="border border-line bg-paper px-2 py-0.5 text-[11px] uppercase text-muted">{{ $defect->environment }}</span>
                                <span class="border border-line bg-paper px-2 py-0.5 text-[11px] text-muted">{{ $defect->ownership }}</span>
                                <span class="border border-line bg-paper px-2 py-0.5 text-[11px] text-muted">{{ $defect->status }}</span>
                                @if ($defect->http_status)
                                    <span class="font-mono text-[11px] text-muted">HTTP {{ $defect->http_status }}</span>
                                @endif
                            </div>
                            <h2 class="mt-2 font-serif text-xl text-ink">{{ $defect->title }}</h2>
                            <p class="mt-1 break-all font-mono text-xs text-muted">{{ $defect->url }}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
                        {{-- Diagnosis Column --}}
                        <div class="flex flex-col gap-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="border border-line bg-paper p-3 text-xs">
                                    <p class="font-medium uppercase tracking-[0.14em] text-muted">Expected</p>
                                    <p class="mt-1 leading-5 text-ink">{{ $defect->expected }}</p>
                                </div>
                                <div class="border border-line bg-paper p-3 text-xs">
                                    <p class="font-medium uppercase tracking-[0.14em] text-muted">Actual Error</p>
                                    <p class="mt-1 leading-5 text-ink">{{ $defect->actual }}</p>
                                </div>
                            </div>

                            <div class="border-l-2 border-ink bg-paper px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-[0.14em] text-ink">Steps to Replicate</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-ink">{{ $defect->steps_to_replicate ?: 'No replication steps recorded yet — add them below.' }}</p>
                            </div>

                            <div class="border-l-2 border-bug bg-paper px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-[0.14em] text-bug">Possible Cause</p>
                                <p class="mt-1 text-sm leading-6 text-ink">
                                    {{ $defect->root_cause ?: 'Not yet analyzed — add the probable cause below.' }}
                                </p>
                            </div>

                            <div class="border-l-2 border-fix bg-paper px-4 py-3">
                                <p class="text-xs font-medium uppercase tracking-[0.14em] text-fix">Recommended Fix / Approach</p>
                                <p class="mt-1 text-sm leading-6 text-ink">
                                    {{ $defect->recommended_fix ?: 'Add a concrete engineering fix or mitigation approach below.' }}
                                </p>
                            </div>

                            @if ($defect->stack_trace)
                                <details class="border border-line bg-paper">
                                    <summary class="cursor-pointer px-3.5 py-2 text-xs font-medium text-muted hover:text-ink">
                                        View stack trace / assertion output
                                    </summary>
                                    <pre class="overflow-x-auto border-t border-line bg-[#181614] p-3 font-mono text-[11px] leading-5 text-[#e5dfd5]">{{ $defect->stack_trace }}</pre>
                                </details>
                            @endif

                            {{-- Inline Edit Steps, Cause & Fix --}}
                            <details class="border border-line bg-paper">
                                <summary class="cursor-pointer px-3.5 py-2 text-xs font-medium text-muted hover:text-ink">
                                    Edit steps to replicate, possible cause &amp; recommended fix
                                </summary>
                                <form method="POST" action="{{ route('qa-pilot.defects.update', ['defect' => $defect], false) }}" class="flex flex-col gap-3 border-t border-line p-3.5">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="return_tab" value="diagnostics_page">
                                    <input type="hidden" name="severity" value="{{ $defect->severity }}">
                                    <input type="hidden" name="ownership" value="{{ $defect->ownership }}">
                                    <input type="hidden" name="status" value="{{ $defect->status }}">

                                    <div>
                                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Business Rule ID</label>
                                        <input type="text" name="business_rule_id" value="{{ $defect->business_rule_id }}" placeholder="e.g. BR-CHK-001" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 font-mono text-xs text-ink">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Steps to Replicate</label>
                                        <textarea name="steps_to_replicate" rows="3" placeholder="1. Open the page&#10;2. Perform the action&#10;3. Observe the error" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">{{ $defect->steps_to_replicate }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Possible Cause</label>
                                        <textarea name="root_cause" rows="2" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">{{ $defect->root_cause }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Recommended Fix / Approach</label>
                                        <textarea name="recommended_fix" rows="3" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">{{ $defect->recommended_fix }}</textarea>
                                    </div>

                                    <div>
                                        <button type="submit" class="cursor-pointer border border-ink bg-paper px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                                            Save Diagnosis
                                        </button>
                                    </div>
                                </form>
                            </details>
                        </div>

                        {{-- Page Issue Screenshot Column --}}
                        <div class="flex flex-col gap-3">
                            <div class="border border-line bg-paper p-2.5">
                                <div class="mb-2 flex items-center justify-between text-[11px] uppercase tracking-[0.14em] text-muted">
                                    <span>Page Issue Screenshot</span>
                                    @if ($shotUrl)
                                        <button
                                            type="button"
                                            data-lightbox-src="{{ $shotUrl }}"
                                            data-lightbox-title="{{ $defect->code }} — {{ $defect->title }}"
                                            class="cursor-pointer text-ink underline underline-offset-4"
                                        >
                                            Expand
                                        </button>
                                    @endif
                                </div>

                                @if ($shotUrl)
                                    <button
                                        type="button"
                                        data-lightbox-src="{{ $shotUrl }}"
                                        data-lightbox-title="{{ $defect->code }} — {{ $defect->title }}"
                                        class="block w-full cursor-pointer overflow-hidden border border-line bg-[#181614] text-left transition hover:opacity-95"
                                    >
                                        <img
                                            src="{{ $shotUrl }}"
                                            alt="Screenshot highlighting issue {{ $defect->code }}"
                                            class="h-auto w-full object-cover"
                                        >
                                    </button>
                                @else
                                    <div class="flex h-44 items-center justify-center border border-dashed border-line bg-panel px-4 text-center text-xs text-muted">
                                        No screenshot attached yet. Upload a Playwright or browser capture below.
                                    </div>
                                @endif
                            </div>

                            <form
                                method="POST"
                                action="{{ route('qa-pilot.defects.screenshot.store', ['defect' => $defect], false) }}"
                                enctype="multipart/form-data"
                                class="flex flex-wrap items-center gap-2 border border-line bg-paper p-2.5"
                            >
                                @csrf
                                <input type="hidden" name="return_to" value="diagnostics_page">
                                <input
                                    type="file"
                                    name="screenshot"
                                    accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                    required
                                    class="min-w-0 flex-1 text-xs text-muted"
                                >
                                <button
                                    type="submit"
                                    class="cursor-pointer border border-line bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
                                >
                                    Upload Capture
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="border border-line bg-panel px-5 py-8 text-center text-sm text-muted">
                    No compiled errors match the current filter.
                </div>
            @endforelse
        </section>
    </main>

    {{-- Screenshot Lightbox Modal --}}
    <div id="diag-lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4" role="dialog" aria-modal="true" aria-labelledby="diag-lightbox-title">
        <div class="flex max-h-[92vh] w-full max-w-5xl flex-col border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                <p id="diag-lightbox-title" class="truncate font-serif text-lg text-ink"></p>
                <button type="button" id="diag-lightbox-close" class="cursor-pointer border border-line bg-panel px-3 py-1 text-xs font-medium text-ink hover:border-ink">
                    Close
                </button>
            </div>
            <div class="overflow-auto bg-[#181614] p-4">
                <img id="diag-lightbox-img" src="" alt="" class="mx-auto max-h-[78vh] w-auto">
            </div>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('diag-lightbox');
            const img = document.getElementById('diag-lightbox-img');
            const title = document.getElementById('diag-lightbox-title');
            const closeBtn = document.getElementById('diag-lightbox-close');

            if (!modal || !img || !title) {
                return;
            }

            const close = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                img.src = '';
            };

            document.querySelectorAll('[data-lightbox-src]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    img.src = btn.dataset.lightboxSrc || '';
                    img.alt = btn.dataset.lightboxTitle || 'Error screenshot';
                    title.textContent = btn.dataset.lightboxTitle || 'Page Issue Screenshot';
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
            });

            closeBtn?.addEventListener('click', close);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    close();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    close();
                }
            });
        })();
    </script>
@endsection
