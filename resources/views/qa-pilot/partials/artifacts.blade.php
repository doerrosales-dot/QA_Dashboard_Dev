<section class="border border-line bg-panel px-5 py-5" aria-labelledby="artifacts-heading">
    <h2 id="artifacts-heading" class="font-serif text-2xl text-ink">Artifact, Screenshot &amp; Trace Viewer</h2>
    <p class="mt-1 text-xs text-muted">
        Inspect failure screenshots, Playwright trace/report artifacts, and downloadable PDF &amp; Markdown release reports.
    </p>

    {{-- Generated Reports --}}
    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="flex flex-col justify-between border border-line bg-paper p-4">
            <div>
                <p class="font-mono text-xs font-semibold text-ink">post-deployment-report-latest.pdf</p>
                <p class="mt-1 text-xs text-muted">Executive release gate summary, 7-suite pass rates, and manual sign-off status.</p>
            </div>
            <a href="{{ route('qa-pilot.reports.post-deployment', absolute: false) }}" class="mt-3 inline-block cursor-pointer border border-ink bg-panel px-3 py-1.5 text-center text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                Download PDF
            </a>
        </div>

        <div class="flex flex-col justify-between border border-line bg-paper p-4">
            <div>
                <p class="font-mono text-xs font-semibold text-ink">failed-tests-latest.pdf</p>
                <p class="mt-1 text-xs text-muted">Compiled open defects, expected vs. actual output, root causes, and SLA timers.</p>
            </div>
            <a href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}" class="mt-3 inline-block cursor-pointer border border-ink bg-panel px-3 py-1.5 text-center text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                Download PDF
            </a>
        </div>

        <div class="flex flex-col justify-between border border-line bg-paper p-4">
            <div>
                <p class="font-mono text-xs font-semibold text-ink">qa-dashboard-login-credentials.pdf</p>
                <p class="mt-1 text-xs text-muted">Local operator emails/passwords and shared desk password for /login.</p>
            </div>
            <a href="{{ route('qa-pilot.reports.login-credentials', absolute: false) }}" class="mt-3 inline-block cursor-pointer border border-ink bg-panel px-3 py-1.5 text-center text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                Download PDF
            </a>
        </div>

        <div class="flex flex-col justify-between border border-line bg-paper p-4">
            <div>
                <p class="font-mono text-xs font-semibold text-ink">deploy-check-latest.md</p>
                <p class="mt-1 text-xs text-muted">Shareable Markdown summary ready to paste into PRs, Trello cards, or Slack.</p>
            </div>
            <a href="{{ route('qa-pilot.reports.markdown', absolute: false) }}" class="mt-3 inline-block cursor-pointer border border-ink bg-panel px-3 py-1.5 text-center text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                Download Markdown
            </a>
        </div>
    </div>

    {{-- Screenshot Gallery --}}
    <div class="mt-6 border-t border-line pt-5">
        <div class="flex items-center justify-between">
            <h3 class="font-serif text-xl text-ink">Failure Screenshots Gallery</h3>
            <a href="{{ route('diagnostics.index', absolute: false) }}" class="text-xs font-medium text-ink underline underline-offset-4">
                Manage captures in Error Diagnostics
            </a>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($defects as $defect)
                @php $shotUrl = $defect->screenshotUrl(); @endphp
                <div class="border border-line bg-paper p-3">
                    <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                        <span class="font-mono font-semibold text-ink">{{ $defect->code }}</span>
                        <span class="text-muted">{{ $defect->severity }} · {{ strtoupper($defect->environment) }}</span>
                    </div>
                    @if ($shotUrl)
                        <button
                            type="button"
                            data-artifact-src="{{ $shotUrl }}"
                            data-artifact-title="{{ $defect->code }} — {{ $defect->title }}"
                            class="block w-full cursor-pointer overflow-hidden border border-line bg-[#181614] transition hover:opacity-95"
                        >
                            <img src="{{ $shotUrl }}" alt="Capture for {{ $defect->code }}" class="h-44 w-full object-cover">
                        </button>
                    @else
                        <div class="flex h-44 items-center justify-center border border-dashed border-line bg-panel text-xs text-muted">
                            No capture attached
                        </div>
                    @endif
                    <p class="mt-2 truncate text-xs text-muted">{{ $defect->title }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Playwright Trace / Video References --}}
    <div class="mt-6 border-t border-line pt-5">
        <h3 class="font-serif text-xl text-ink">Playwright HTML Reports &amp; Failure Traces</h3>
        <div class="mt-3 flex flex-col gap-2 text-xs">
            @foreach ($runs->take(5) as $run)
                <div class="flex flex-wrap items-center justify-between gap-2 border border-line bg-paper px-3.5 py-2.5">
                    <div>
                        <span class="font-mono font-semibold text-ink">Run #{{ $run->id }}</span>
                        <span class="ml-2 text-muted">{{ strtoupper($run->environment) }} · {{ $run->runner_type }} ({{ $run->cache_mode ?? 'normal' }})</span>
                        <p class="mt-0.5 font-mono text-[11px] text-muted">playwright-report/run-{{ $run->id }}/index.html · trace.zip · video.webm</p>
                    </div>
                    <span class="font-mono text-muted">{{ number_format($run->pass_rate, 2) }}% · {{ $run->gate }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<div id="artifact-lightbox" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4" role="dialog" aria-modal="true">
    <div class="flex max-h-[92vh] w-full max-w-5xl flex-col border border-line bg-paper">
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <p id="artifact-lightbox-title" class="truncate font-serif text-lg text-ink"></p>
            <button type="button" id="artifact-lightbox-close" class="cursor-pointer border border-line bg-panel px-3 py-1 text-xs font-medium text-ink">Close</button>
        </div>
        <div class="overflow-auto bg-[#181614] p-4">
            <img id="artifact-lightbox-img" src="" alt="" class="mx-auto max-h-[78vh] w-auto">
        </div>
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('artifact-lightbox');
        const img = document.getElementById('artifact-lightbox-img');
        const title = document.getElementById('artifact-lightbox-title');
        const closeBtn = document.getElementById('artifact-lightbox-close');
        if (!modal || !img || !title) return;
        const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); img.src = ''; };
        document.querySelectorAll('[data-artifact-src]').forEach((btn) => {
            btn.addEventListener('click', () => {
                img.src = btn.dataset.artifactSrc || '';
                title.textContent = btn.dataset.artifactTitle || 'Artifact';
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });
        closeBtn?.addEventListener('click', close);
        modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    })();
</script>
