@php
    $liveRun = $latestByEnv['live'];
    $trelloSummary = implode("\n", [
        'QA Pilot Run Summary (QA-PS-001)',
        'Environment: LIVE (https://www.plumbersstock.com)',
        'Run Timestamp: '.(\App\Support\ChinaTime::format($liveRun?->finished_at ?? now())),
        'Suites: '.($liveRun?->passed_tests ?? 0).'/'.($liveRun?->total_tests ?? 0).' passed ('.number_format((float) ($liveRun?->pass_rate ?? 100), 2).'%) | Gate: '.$computedGate,
        'Open Findings: '.$openCritical.' Critical, '.$openMajor.' Major, '.$openMinor.' Minor',
        'Top Root Causes: '.($defects->where('status', '!=', 'Verified Closed')->take(2)->map(fn ($d) => $d->code.': '.($d->root_cause ?: $d->title))->implode(' | ') ?: 'None'),
        'Failed Tests PDF: '.url(route('qa-pilot.reports.failed-tests', absolute: false)),
    ]);
@endphp

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="triage-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="triage-heading" class="font-serif text-2xl text-ink">Defect Triage &amp; Trello Integration</h2>
            <p class="mt-1 text-xs text-muted">SLA targets: Critical &lt; 1 hr · Major &lt; 1 business day · Minor next sprint. Runner and scheduler failures are logged here automatically.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                id="copy-trello-summary"
                data-copy-target="trello-summary-text"
                class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper transition hover:opacity-90"
            >
                Copy Trello Summary
            </button>
            <a href="{{ route('qa-pilot.reports.failed-tests', absolute: false) }}" class="border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink">
                Download Failed Tests PDF
            </a>
        </div>
    </div>

    <textarea id="trello-summary-text" class="sr-only" readonly>{{ $trelloSummary }}</textarea>

    <div class="mt-5 flex flex-col gap-4">
        @foreach ($defects as $defect)
            <article class="border border-line bg-paper p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-ink">{{ $defect->code }}</span>
                            @if ($defect->business_rule_id)
                                <span class="border border-ink/30 bg-panel px-2 py-0.5 font-mono text-[11px] font-medium text-ink">{{ $defect->business_rule_id }}</span>
                            @endif
                            <span class="border border-line bg-panel px-2 py-0.5 text-[11px] uppercase text-muted">{{ $defect->environment }}</span>
                            <span class="border border-line bg-panel px-2 py-0.5 text-[11px] text-muted">{{ $defect->suite }}</span>
                            @if ($defect->http_status)
                                <span class="font-mono text-[11px] text-muted">HTTP {{ $defect->http_status }}</span>
                            @endif
                            @if ($defect->cloudflare_flagged)
                                <span class="bg-bug-soft px-2 py-0.5 text-[11px] font-medium text-bug">Manual Browser Verification Required</span>
                            @endif
                        </div>
                        <h3 class="mt-1.5 font-serif text-lg text-ink">{{ $defect->title }}</h3>
                        <p class="mt-1 break-all font-mono text-xs text-muted">{{ $defect->url }}</p>
                    </div>

                    <div class="text-right text-xs">
                        <span class="inline-block px-2 py-0.5 font-medium {{ $defect->severity === 'Critical' ? 'bg-warn/15 text-warn' : ($defect->severity === 'Major' ? 'bg-bug-soft text-bug' : 'border border-line bg-panel text-muted') }}">
                            {{ $defect->severity }}
                        </span>
                        <p class="mt-1 text-[11px] text-muted">SLA: {{ $defect->slaLabel() }}</p>
                    </div>
                </div>

                <dl class="mt-3 grid gap-2 border-t border-line pt-3 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="uppercase tracking-[0.12em] text-muted">Expected</dt>
                        <dd class="mt-0.5 text-ink">{{ $defect->expected }}</dd>
                    </div>
                    <div>
                        <dt class="uppercase tracking-[0.12em] text-muted">Actual</dt>
                        <dd class="mt-0.5 text-ink">{{ $defect->actual }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('qa-pilot.defects.update', ['defect' => $defect], false) }}" class="mt-3 grid gap-2 border-t border-line pt-3 sm:grid-cols-4 sm:items-end">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Severity</label>
                        <select name="severity" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                            @foreach (\App\Models\QaDefect::SEVERITIES as $sev)
                                <option value="{{ $sev }}" @selected($defect->severity === $sev)>{{ $sev }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Ownership</label>
                        <select name="ownership" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                            @foreach (\App\Models\QaDefect::OWNERSHIPS as $own)
                                <option value="{{ $own }}" @selected($defect->ownership === $own)>{{ $own }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Status</label>
                        <select name="status" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                            @foreach (\App\Models\QaDefect::STATUSES as $st)
                                <option value="{{ $st }}" @selected($defect->status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="border border-ink bg-panel px-3 py-1.5 text-xs font-medium text-ink hover:bg-ink hover:text-paper">
                        Save Triage
                    </button>

                    <div class="sm:col-span-3">
                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Root Cause</label>
                        <input type="text" name="root_cause" value="{{ $defect->root_cause }}" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">
                    </div>

                    <div>
                        <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Business Rule ID</label>
                        <input type="text" name="business_rule_id" value="{{ $defect->business_rule_id }}" placeholder="BR-CHK-001" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 font-mono text-xs text-ink">
                    </div>
                </form>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5 text-xs">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('diagnostics.index', absolute: false) }}" class="text-muted underline underline-offset-4 hover:text-ink">
                            Open in Error Diagnostics
                        </a>
                    </div>
                    <div>
                        <textarea id="trello-card-report-{{ $defect->id }}" class="sr-only" readonly>{{ $defect->trelloCardReport() }}</textarea>
                        <button
                            type="button"
                            data-open-trello-modal="trello-card-report-{{ $defect->id }}"
                            data-trello-modal-title="{{ $defect->code }} — Trello Card Report"
                            class="cursor-pointer border border-line bg-panel px-2.5 py-1 text-xs font-medium text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
                        >
                            View Trello Card Report
                        </button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

{{-- Log New Defect --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="new-defect-heading">
    <h2 id="new-defect-heading" class="font-serif text-xl text-ink">Log Defect Manually</h2>
    <form method="POST" action="{{ route('qa-pilot.defects.store', absolute: false) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
        @csrf
        <input type="text" name="code" required placeholder="Defect ID (e.g. LIVE-CO015)" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
        <input type="text" name="suite" required placeholder="Suite (e.g. Checkout, Search)" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
        <input type="text" name="title" required placeholder="Short defect title" class="border border-line bg-paper px-3 py-2 text-sm text-ink sm:col-span-2">
        <input type="text" name="url" required placeholder="https://www.plumbersstock.com/..." class="border border-line bg-paper px-3 py-2 text-sm text-ink">
        <input type="number" name="http_status" placeholder="HTTP status (optional, e.g. 404)" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
        <input type="text" name="expected" required placeholder="Expected behavior" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
        <input type="text" name="actual" required placeholder="Actual behavior" class="border border-line bg-paper px-3 py-2 text-sm text-ink">

        <select name="environment" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
            @foreach (\App\Support\QaTargetEnvironments::keys() as $envKey)
                <option value="{{ $envKey }}" @selected($envKey === 'live')>
                    {{ \App\Support\QaTargetEnvironments::label($envKey) }}
                </option>
            @endforeach
        </select>

        <select name="severity" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
            <option value="Major">Major</option>
            <option value="Critical">Critical</option>
            <option value="Minor">Minor</option>
        </select>

        <select name="ownership" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
            @foreach (\App\Models\QaDefect::OWNERSHIPS as $own)
                <option value="{{ $own }}">{{ $own }}</option>
            @endforeach
        </select>

        <label class="flex items-center gap-2 text-xs text-muted">
            <input type="checkbox" name="cloudflare_flagged" value="1">
            Cloudflare Turnstile (HTTP 403 / cf-mitigated: challenge)
        </label>

        <div class="sm:col-span-2">
            <button type="submit" class="border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper">Log Defect</button>
        </div>
    </form>
</section>

{{-- Trello Card Report Modal --}}
<div id="trello-report-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4" role="dialog" aria-modal="true" aria-labelledby="trello-modal-title">
    <div class="flex max-h-[90vh] w-full max-w-3xl flex-col border border-line bg-paper">
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
            <div>
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Copy &amp; Paste into Trello Card</p>
                <h3 id="trello-modal-title" class="font-serif text-lg text-ink">Trello Card Report</h3>
            </div>
            <button type="button" id="trello-modal-close" class="cursor-pointer border border-line bg-panel px-3 py-1 text-xs font-medium text-ink hover:border-ink">
                Close
            </button>
        </div>

        <div class="flex-1 overflow-auto p-4">
            <textarea
                id="trello-modal-body"
                rows="20"
                class="w-full border border-line bg-panel p-3 font-mono text-xs leading-5 text-ink focus:border-ink focus:outline-none"
            ></textarea>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 py-3">
            <span class="text-xs text-muted">Review or edit above, then copy into your Trello card description.</span>
            <div class="flex items-center gap-2">
                <button type="button" id="trello-modal-select" class="cursor-pointer border border-line bg-panel px-3 py-1.5 text-xs font-medium text-ink hover:border-ink">
                    Select All
                </button>
                <button type="button" id="trello-modal-copy" class="cursor-pointer border border-ink bg-ink px-3.5 py-1.5 text-xs font-medium text-paper transition hover:opacity-90">
                    Copy to Clipboard
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        const copyText = async (text) => {
            try {
                await navigator.clipboard.writeText(text);
            } catch {
                const helper = document.createElement('textarea');
                helper.value = text;
                helper.setAttribute('readonly', '');
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();
                document.execCommand('copy');
                helper.remove();
            }
        };

        document.querySelectorAll('[data-copy-target]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const source = document.getElementById(btn.dataset.copyTarget);
                if (!source) return;

                const original = btn.textContent;
                await copyText(source.value);
                btn.textContent = 'Copied for Trello!';
                setTimeout(() => { btn.textContent = original; }, 2000);
            });
        });

        const modal = document.getElementById('trello-report-modal');
        const titleEl = document.getElementById('trello-modal-title');
        const bodyEl = document.getElementById('trello-modal-body');
        const closeBtn = document.getElementById('trello-modal-close');
        const selectBtn = document.getElementById('trello-modal-select');
        const copyBtn = document.getElementById('trello-modal-copy');

        if (!modal || !titleEl || !bodyEl) return;

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.querySelectorAll('[data-open-trello-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const source = document.getElementById(btn.dataset.openTrelloModal);
                if (!source) return;

                titleEl.textContent = btn.dataset.trelloModalTitle || 'Trello Card Report';
                bodyEl.value = source.value;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                bodyEl.focus();
            });
        });

        selectBtn?.addEventListener('click', () => {
            bodyEl.focus();
            bodyEl.select();
        });

        copyBtn?.addEventListener('click', async () => {
            const original = copyBtn.textContent;
            await copyText(bodyEl.value);
            copyBtn.textContent = 'Copied!';
            setTimeout(() => { copyBtn.textContent = original; }, 2000);
        });

        closeBtn?.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
        });
    })();
</script>

