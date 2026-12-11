@php
    $activeErrors = $defects->where('status', '!=', 'Verified Closed');
    $byOwnership = [
        'Frontend - PSLite' => $activeErrors->where('ownership', 'Frontend - PSLite')->count(),
        'Backend / API' => $activeErrors->where('ownership', 'Backend / API')->count(),
        'Edge / CDN / Nginx' => $activeErrors->where('ownership', 'Edge / CDN / Nginx')->count(),
    ];
@endphp

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="diagnostics-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Compiled Error Analysis</p>
            <h2 id="diagnostics-heading" class="mt-1 font-serif text-2xl text-ink">Error Diagnostics, Possible Causes &amp; Recommended Fixes</h2>
            <p class="mt-1 text-sm text-muted">
                Every compiled failure paired with its probable root cause, engineering fix approach, and annotated page screenshot.
            </p>
        </div>
        <a
            href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}"
            class="border border-ink bg-ink px-3.5 py-2 text-xs font-medium text-paper transition hover:opacity-90"
        >
            Export Compiled PDF
        </a>
    </div>

    {{-- Ownership Breakdown --}}
    <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden border border-line bg-line sm:grid-cols-4">
        <div class="bg-paper px-4 py-3">
            <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Compiled Errors</dt>
            <dd class="mt-1 font-serif text-2xl text-ink">{{ $activeErrors->count() }}</dd>
        </div>
        @foreach ($byOwnership as $owner => $count)
            <div class="bg-paper px-4 py-3">
                <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">{{ $owner }}</dt>
                <dd class="mt-1 font-serif text-2xl text-ink">{{ $count }}</dd>
            </div>
        @endforeach
    </dl>
</section>

{{-- Compiled Error Cards --}}
<section class="flex flex-col gap-5" aria-label="Compiled error diagnostic cards">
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
                        <span class="border border-line bg-paper px-2 py-0.5 text-[11px] uppercase text-muted">{{ $defect->environment }}</span>
                        <span class="border border-line bg-paper px-2 py-0.5 text-[11px] text-muted">{{ $defect->ownership }}</span>
                        <span class="border border-line bg-paper px-2 py-0.5 text-[11px] text-muted">{{ $defect->status }}</span>
                        @if ($defect->http_status)
                            <span class="font-mono text-[11px] text-muted">HTTP {{ $defect->http_status }}</span>
                        @endif
                    </div>
                    <h3 class="mt-2 font-serif text-xl text-ink">{{ $defect->title }}</h3>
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

                    {{-- Inline Edit Steps, Cause & Fix --}}
                    <details class="border border-line bg-paper">
                        <summary class="cursor-pointer px-3.5 py-2 text-xs font-medium text-muted hover:text-ink">
                            Edit steps to replicate, possible cause &amp; recommended fix
                        </summary>
                        <form method="POST" action="{{ route('qa-pilot.defects.update', ['defect' => $defect], false) }}" class="flex flex-col gap-3 border-t border-line p-3.5">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="return_tab" value="diagnostics">
                            <input type="hidden" name="severity" value="{{ $defect->severity }}">
                            <input type="hidden" name="ownership" value="{{ $defect->ownership }}">
                            <input type="hidden" name="status" value="{{ $defect->status }}">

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
                                <button type="submit" class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper">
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
                                    class="text-ink underline underline-offset-4"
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
                                class="block w-full overflow-hidden border border-line bg-[#181614] text-left transition hover:opacity-95"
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
                        <input
                            type="file"
                            name="screenshot"
                            required
                            accept="image/png,image/jpeg,image/webp"
                            class="min-w-0 flex-1 text-xs text-muted file:mr-2 file:border-0 file:bg-ink file:px-2.5 file:py-1 file:text-[11px] file:font-medium file:text-paper"
                        >
                        <button type="submit" class="border border-line bg-panel px-2.5 py-1 text-xs font-medium text-ink hover:border-ink/40">
                            Upload Capture
                        </button>
                    </form>
                </div>
            </div>
        </article>
    @empty
        <div class="border border-line bg-panel px-6 py-12 text-center">
            <p class="font-serif text-2xl text-ink">No compiled errors</p>
            <p class="mt-2 text-sm text-muted">All test suites are green.</p>
        </div>
    @endforelse
</section>

{{-- Fullscreen Screenshot Lightbox --}}
<div
    id="screenshot-lightbox"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="lightbox-title"
>
    <div class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden border border-[#cbbfae] bg-[#181614] text-[#f6f1e8] shadow-2xl">
        <div class="flex items-center justify-between border-b border-white/10 px-4 py-3">
            <h3 id="lightbox-title" class="truncate font-serif text-lg"></h3>
            <button type="button" id="lightbox-close" class="border border-white/25 px-3 py-1 text-xs font-medium hover:bg-white/10">Close</button>
        </div>
        <div class="flex-1 overflow-auto p-4">
            <img id="lightbox-img" src="" alt="" class="mx-auto max-h-[78vh] w-auto">
        </div>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('screenshot-lightbox');
        const img = document.getElementById('lightbox-img');
        const title = document.getElementById('lightbox-title');
        const closeBtn = document.getElementById('lightbox-close');
        if (!modal || !img || !closeBtn) return;

        function close() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            img.src = '';
        }

        document.querySelectorAll('[data-lightbox-src]').forEach((btn) => {
            btn.addEventListener('click', () => {
                img.src = btn.getAttribute('data-lightbox-src');
                img.alt = btn.getAttribute('data-lightbox-title') || 'Issue screenshot';
                title.textContent = btn.getAttribute('data-lightbox-title') || 'Page Issue Screenshot';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                closeBtn.focus();
            });
        });

        closeBtn.addEventListener('click', close);
        modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
    })();
</script>
