@php
    $workerHealth = $workerHealth ?? ['ready' => false, 'mode' => 'simulation', 'summary' => '', 'checks' => []];
    $healthTone = match ($workerHealth['mode'] ?? '') {
        'live_pnpm' => 'border-fix/40 bg-fix-soft text-fix',
        'live_http' => 'border-warn/40 bg-warn/10 text-warn',
        default => 'border-line bg-paper text-muted',
    };
@endphp

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="runner-heading">
    <h2 id="runner-heading" class="font-serif text-2xl text-ink">Test Runner, Scheduler &amp; Live Console</h2>
    <p class="mt-1 text-sm text-muted">
        Trigger QA-PS-001 suites against Local, Dev/Staging, Live (internal), or Live (www) with real-time SSE log streaming, cache-mode toggles, log search, and cancellation.
        Detected failures are written to Defect Triage when the run finishes.
    </p>

    <div class="mt-4 border px-4 py-3 {{ $healthTone }}" role="status" aria-label="Worker readiness">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-medium uppercase tracking-[0.14em]">
                    Worker · {{ str_replace('_', ' ', strtoupper((string) ($workerHealth['mode'] ?? 'unknown'))) }}
                </p>
                <p class="mt-1 text-sm text-ink">{{ $workerHealth['summary'] ?? '' }}</p>
            </div>
            <code class="shrink-0 border border-line bg-panel px-2 py-1 font-mono text-[11px] text-muted">php artisan qa:worker-check</code>
        </div>
        @if (! empty($workerHealth['checks']))
            <ul class="mt-3 grid gap-1.5 text-xs text-ink sm:grid-cols-2">
                @foreach ($workerHealth['checks'] as $check)
                    <li class="flex gap-2">
                        <span class="font-mono {{ $check['ok'] ? 'text-fix' : 'text-warn' }}">{{ $check['ok'] ? 'OK' : '!!' }}</span>
                        <span><span class="font-medium">{{ $check['label'] }}:</span> {{ $check['detail'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
        <p class="mt-3 text-[11px] text-muted">
            Scheduler needs <code class="font-mono">php artisan schedule:work</code> (or Task Scheduler every minute via <code class="font-mono">bin/qa-schedule-run.cmd</code>) and <code class="font-mono">QUEUE_CONNECTION=sync</code> (default) so due jobs actually execute.
        </p>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <div class="flex items-center gap-2">
            <label for="runner-env" class="text-xs font-medium uppercase tracking-[0.14em] text-muted">Target Environment</label>
            <select id="runner-env" class="border border-line bg-paper px-3 py-1.5 text-sm text-ink">
                @foreach (\App\Support\QaTargetEnvironments::keys() as $envKey)
                    <option value="{{ $envKey }}" @selected($envKey === 'live')>
                        {{ \App\Support\QaTargetEnvironments::label($envKey) }} ({{ config("qa.environments.{$envKey}") }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="runner-cache-mode" class="text-xs font-medium uppercase tracking-[0.14em] text-muted">Cache Mode</label>
            <select id="runner-cache-mode" class="border border-line bg-paper px-3 py-1.5 text-sm text-ink">
                <option value="normal">Normal Cache</option>
                <option value="no-cache">No-Cache (Fresh Assets)</option>
            </select>
        </div>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <button
            type="button"
            data-trigger-runner="deploy_check"
            class="group cursor-pointer border border-line bg-paper px-4 py-3 text-left text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
        >
            <span class="block text-sm font-medium">Full Deploy Check</span>
            <span class="mt-0.5 block font-mono text-[11px] text-muted group-hover:text-paper/80">pnpm run test:deploy</span>
        </button>

        <button
            type="button"
            data-trigger-runner="playwright_smoke"
            class="group cursor-pointer border border-line bg-paper px-4 py-3 text-left text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
        >
            <span class="block text-sm font-medium">Playwright Live Smoke &amp; Link Crawl</span>
            <span class="mt-0.5 block font-mono text-[11px] text-muted group-hover:text-paper/80">pnpm run test:e2e:live</span>
        </button>

        <button
            type="button"
            data-trigger-runner="chunk_check"
            class="group cursor-pointer border border-line bg-paper px-4 py-3 text-left text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
        >
            <span class="block text-sm font-medium">No-Cache ChunkLoadError &amp; Asset Integrity</span>
            <span class="mt-0.5 block font-mono text-[11px] text-muted group-hover:text-paper/80">scripts/check-chunk-integrity.ts --no-cache</span>
        </button>

        <button
            type="button"
            data-trigger-runner="seo_redirect_check"
            class="group cursor-pointer border border-line bg-paper px-4 py-3 text-left text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
        >
            <span class="block text-sm font-medium">SEO, Legacy Redirects &amp; HTTP 410 Check</span>
            <span class="mt-0.5 block font-mono text-[11px] text-muted group-hover:text-paper/80">/cart, /checkout &amp; retired categories</span>
        </button>

        <button
            type="button"
            data-trigger-runner="compile_pdf"
            class="group cursor-pointer border border-line bg-paper px-4 py-3 text-left text-ink transition hover:border-ink hover:bg-ink hover:text-paper"
        >
            <span class="block text-sm font-medium">Compile Failed Tests PDF</span>
            <span class="mt-0.5 block font-mono text-[11px] text-muted group-hover:text-paper/80">scripts/compile-failed-tests-pdf.ts</span>
        </button>
    </div>

    <div class="mt-5">
        <div class="flex flex-wrap items-center justify-between gap-2 border border-b-0 border-line bg-[#1c1916] px-3 py-2 text-xs text-[#b7aea3]">
            <span id="console-status" class="font-mono">Idle — select a suite above to stream output</span>
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    id="console-filter"
                    placeholder="Filter logs..."
                    class="w-36 border border-[#3c352e] bg-[#141210] px-2 py-0.5 font-mono text-[11px] text-[#f6f1e8] placeholder:text-[#7c7268]"
                >
                <button type="button" id="console-stop" class="hidden cursor-pointer border border-warn bg-warn/20 px-2.5 py-0.5 font-medium text-warn hover:bg-warn hover:text-paper">
                    Stop Run
                </button>
                <button type="button" id="console-reload" class="hidden cursor-pointer border border-[#3c352e] px-2 py-0.5 text-[#f6f1e8] hover:bg-[#2a2520]">
                    Refresh history
                </button>
            </div>
        </div>
        <div
            id="live-console-output"
            class="h-64 overflow-y-auto border border-line bg-[#141210] p-4 font-mono text-xs leading-5 text-[#f6f1e8]"
        >Ready to run QA-PS-001 suites...</div>
    </div>
</section>

{{-- Scheduled Runs Manager --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="schedules-heading">
    <h2 id="schedules-heading" class="font-serif text-xl text-ink">Scheduled Runs Manager</h2>
    <p class="mt-1 text-xs text-muted">
        Configure recurring daily or post-deploy smoke checks with one-click enable/pause toggles.
        Due jobs are dispatched by <code class="font-mono">php artisan schedule:run</code> / <code class="font-mono">qa:dispatch-due-schedules</code>.
    </p>

    <div class="mt-4 flex flex-col gap-2.5">
        @forelse ($schedules as $job)
            <div class="flex flex-wrap items-center justify-between gap-3 border border-line bg-paper px-4 py-3 text-xs">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium text-ink">{{ $job->name }}</span>
                        <span class="border border-line bg-panel px-1.5 py-0.5 font-mono text-[10px] uppercase text-muted">{{ $job->environment }}</span>
                        <span class="border border-line bg-panel px-1.5 py-0.5 font-mono text-[10px] text-muted">{{ $job->cache_mode }}</span>
                        <span class="px-1.5 py-0.5 text-[10px] font-medium {{ $job->enabled ? 'bg-fix-soft text-fix' : 'border border-line bg-panel text-muted' }}">
                            {{ $job->enabled ? 'Active' : 'Paused' }}
                        </span>
                    </div>
                    <p class="mt-1 font-mono text-[11px] text-muted">
                        {{ $job->schedule_label }} ({{ $job->cron_expression }}) · {{ $job->runner_type }}
                        @if ($job->last_run_at)
                            · Last: {{ \App\Support\ChinaTime::format($job->last_run_at) }}
                        @endif
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('qa-pilot.schedules.toggle', ['schedule' => $job], false) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="cursor-pointer border border-line bg-panel px-2.5 py-1 text-xs text-ink hover:border-ink">
                            {{ $job->enabled ? 'Pause' : 'Enable' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('qa-pilot.schedules.destroy', ['schedule' => $job], false) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cursor-pointer border border-line bg-panel px-2.5 py-1 text-xs text-warn hover:border-warn">
                            Delete
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-xs text-muted">No scheduled jobs configured yet.</p>
        @endforelse
    </div>

    <details class="mt-4 border border-line bg-paper">
        <summary class="cursor-pointer px-3.5 py-2 text-xs font-medium text-muted hover:text-ink">
            + Add Scheduled Smoke Check
        </summary>
        <form method="POST" action="{{ route('qa-pilot.schedules.store', absolute: false) }}" class="grid gap-3 border-t border-line p-3.5 sm:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Job Name</label>
                <input type="text" name="name" required placeholder="e.g. Morning Live Checkout Smoke" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Environment</label>
                <select name="environment" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                    @foreach (\App\Support\QaTargetEnvironments::keys() as $envKey)
                        <option value="{{ $envKey }}" @selected($envKey === 'live')>
                            {{ \App\Support\QaTargetEnvironments::label($envKey) }} ({{ config("qa.environments.{$envKey}") }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Suite</label>
                <select name="runner_type" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                    <option value="deploy_check">Full Deploy Check</option>
                    <option value="playwright_smoke">Playwright Smoke</option>
                    <option value="chunk_check">No-Cache Chunk Check</option>
                    <option value="seo_redirect_check">SEO &amp; Redirect Check</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Cache Mode</label>
                <select name="cache_mode" class="mt-1 w-full border border-line bg-panel px-2 py-1.5 text-xs text-ink">
                    <option value="normal">Normal</option>
                    <option value="no-cache">No-Cache</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Cron Expression</label>
                <input type="text" name="cron_expression" required value="0 8 * * *" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 font-mono text-xs text-ink">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Human Schedule Label</label>
                <input type="text" name="schedule_label" required placeholder="Daily at 8:00 AM" class="mt-1 w-full border border-line bg-panel px-2.5 py-1.5 text-xs text-ink">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full cursor-pointer border border-ink bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                    Save Schedule
                </button>
            </div>
        </form>
    </details>
</section>

{{-- Run History --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="history-heading">
    <h2 id="history-heading" class="font-serif text-xl text-ink">Run History ({{ $runs->count() }})</h2>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-line text-xs uppercase tracking-[0.14em] text-muted">
                    <th class="py-2 pr-4 font-medium">Timestamp</th>
                    <th class="py-2 pr-4 font-medium">Env</th>
                    <th class="py-2 pr-4 font-medium">Suite / Command</th>
                    <th class="py-2 pr-4 font-medium">Pass / Total</th>
                    <th class="py-2 pr-4 font-medium">Duration</th>
                    <th class="py-2 pr-4 font-medium">Gate</th>
                    <th class="py-2 font-medium">Artifacts</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($runs as $run)
                    <tr>
                        <td class="py-2.5 pr-4 text-xs text-muted">{{ \App\Support\ChinaTime::format($run->started_at ?? $run->created_at) }}</td>
                        <td class="py-2.5 pr-4 font-mono text-xs uppercase text-ink">{{ $run->environment }}</td>
                        <td class="py-2.5 pr-4 font-mono text-xs text-muted">{{ $run->command }}</td>
                        <td class="py-2.5 pr-4 text-xs text-ink">{{ $run->passed_tests }}/{{ $run->total_tests }} ({{ number_format($run->pass_rate, 1) }}%)</td>
                        <td class="py-2.5 pr-4 text-xs text-muted">{{ $run->duration_seconds }}s</td>
                        <td class="py-2.5 pr-4">
                            <span class="font-mono text-xs font-semibold {{ $run->gate === 'NO-GO' ? 'text-warn' : ($run->gate === 'CONDITIONAL' ? 'text-bug' : 'text-fix') }}">
                                {{ $run->gate }}
                            </span>
                        </td>
                        <td class="py-2.5 text-xs">
                            <a href="{{ route('qa-pilot.reports.post-deployment', absolute: false) }}" class="text-ink underline underline-offset-4">PDF</a>
                            <span class="mx-1 text-muted">·</span>
                            <a href="{{ route('qa-pilot.reports.markdown', absolute: false) }}" class="text-muted underline underline-offset-4 hover:text-ink">MD</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<script>
    (() => {
        const output = document.getElementById('live-console-output');
        const statusEl = document.getElementById('console-status');
        const envSelect = document.getElementById('runner-env');
        const cacheSelect = document.getElementById('runner-cache-mode');
        const filterInput = document.getElementById('console-filter');
        const stopBtn = document.getElementById('console-stop');
        const reloadBtn = document.getElementById('console-reload');
        let activeSource = null;
        let allLines = [];

        const renderLines = () => {
            const q = (filterInput?.value || '').trim().toLowerCase();
            output.innerHTML = '';
            const visible = q ? allLines.filter((l) => l.toLowerCase().includes(q)) : allLines;
            visible.forEach((line) => {
                const div = document.createElement('div');
                div.textContent = line;
                if (line.includes('[MAJOR]') || line.includes('FAIL') || line.includes('NO-GO')) {
                    div.style.color = '#f87171';
                } else if (line.includes('[PASS]') || line.includes('GO')) {
                    div.style.color = '#86efac';
                } else if (line.includes('Cloudflare') || line.includes('CONDITIONAL')) {
                    div.style.color = '#fbbf24';
                }
                output.appendChild(div);
            });
            output.scrollTop = output.scrollHeight;
        };

        filterInput?.addEventListener('input', renderLines);
        reloadBtn?.addEventListener('click', () => window.location.reload());

        stopBtn?.addEventListener('click', () => {
            if (activeSource) {
                activeSource.close();
                activeSource = null;
            }
            allLines.push('[runner] Run cancelled by operator.');
            renderLines();
            statusEl.textContent = 'Cancelled by operator.';
            stopBtn.classList.add('hidden');
        });

        document.querySelectorAll('[data-trigger-runner]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (activeSource) {
                    activeSource.close();
                }

                const runner = btn.getAttribute('data-trigger-runner');
                const env = envSelect ? envSelect.value : 'live';
                const cacheMode = cacheSelect ? cacheSelect.value : 'normal';
                const url = `{{ route('qa-pilot.runs.stream', absolute: false) }}?runner=${encodeURIComponent(runner)}&environment=${encodeURIComponent(env)}&cache_mode=${encodeURIComponent(cacheMode)}`;

                allLines = [];
                renderLines();
                statusEl.textContent = `Running ${runner} on ${env.toUpperCase()} (${cacheMode})...`;
                reloadBtn?.classList.add('hidden');
                stopBtn?.classList.remove('hidden');

                activeSource = new EventSource(url);
                let finishedCleanly = false;

                activeSource.addEventListener('log', (event) => {
                    const data = JSON.parse(event.data);
                    allLines.push(data.line);
                    renderLines();
                });

                activeSource.addEventListener('done', (event) => {
                    finishedCleanly = true;
                    const data = JSON.parse(event.data);
                    const logged = Number(data.defects_logged || 0);
                    const linked = Number(data.defects_linked || 0);
                    const triageNote = logged > 0
                        ? ` · ${logged} logged to Defect Triage`
                        : (linked > 0 ? ` · ${linked} already open in Defect Triage` : '');
                    statusEl.textContent = `Finished — Gate: ${data.gate} (${data.passed}/${data.total}, ${data.pass_rate}%)${triageNote}`;
                    stopBtn?.classList.add('hidden');
                    reloadBtn?.classList.remove('hidden');
                    activeSource?.close();
                    activeSource = null;
                });

                activeSource.onerror = () => {
                    // EventSource also errors after a normal close(); ignore that case.
                    if (finishedCleanly) {
                        return;
                    }

                    statusEl.textContent = 'Stream disconnected — pnpm may still be running in the background. Check Run History / PSLite test-results.';
                    allLines.push('[runner] SSE stream disconnected before a Finished event. Open PSLite test-results/deploy-check for the on-disk summary.');
                    renderLines();
                    stopBtn?.classList.add('hidden');
                    reloadBtn?.classList.remove('hidden');
                    if (activeSource) {
                        activeSource.close();
                        activeSource = null;
                    }
                };
            });
        });
    })();
</script>
