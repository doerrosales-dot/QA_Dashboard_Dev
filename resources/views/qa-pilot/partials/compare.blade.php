<section class="border border-line bg-panel px-5 py-5" aria-labelledby="compare-heading">
    <h2 id="compare-heading" class="font-serif text-2xl text-ink">Run Comparison &amp; Regression Diff</h2>
    <p class="mt-1 max-w-3xl text-sm text-muted">
        Each suite type compares only against its own history. Pick a baseline and a newer target to see what got worse, what stayed broken, and what improved.
    </p>
</section>

@foreach ($compareGroups as $type => $group)
    @php
        $groupRuns = $group['runs'];
        $baseRun = $group['baseRun'];
        $targetRun = $group['targetRun'];
        $diff = $group['diff'];
        $rateDelta = $diff['pass_rate_delta'];
        $durDelta = $diff['duration_delta'];
        $regressionCount = count($diff['regressions']);
        $fixedCount = count($diff['fixed']);
        $persistentCount = count($diff['persistent']);
        $gateClass = fn (?string $gate): string => match ($gate) {
            'NO-GO' => 'bg-warn/15 text-warn',
            'CONDITIONAL' => 'bg-bug-soft text-bug',
            'GO' => 'bg-fix-soft text-fix',
            default => 'border border-line bg-paper text-muted',
        };
    @endphp

    <section class="border border-line bg-panel px-5 py-5" aria-labelledby="compare-{{ $type }}-heading">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
            <div class="min-w-0">
                <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-muted">{{ str_replace('_', ' ', $type) }}</p>
                <h3 id="compare-{{ $type }}-heading" class="mt-0.5 font-serif text-xl text-ink">{{ $group['label'] }}</h3>
            </div>
            <span class="shrink-0 border border-line bg-paper px-2.5 py-1 font-mono text-xs text-muted">
                {{ $groupRuns->count() }} {{ $groupRuns->count() === 1 ? 'run' : 'runs' }}
            </span>
        </div>

        @if ($groupRuns->count() < 2)
            <p class="mt-4 border border-line bg-paper px-4 py-3 text-sm text-muted">
                Only one {{ $group['label'] }} run is recorded
                (#…{{ $targetRun->shortId() }} · {{ \App\Support\QaTargetEnvironments::label($targetRun->environment) }} · {{ number_format($targetRun->pass_rate, 1) }}%).
                Run this suite again to unlock a baseline vs target comparison.
            </p>
        @else
            <form method="GET" action="{{ route('qa-pilot.index', absolute: false) }}" class="mt-4 space-y-4">
                <input type="hidden" name="tab" value="compare">
                @foreach ($compareGroups as $otherType => $otherGroup)
                    @if ($otherType !== $type)
                        <input type="hidden" name="base[{{ $otherType }}]" value="{{ $otherGroup['baseRun']?->id }}">
                        <input type="hidden" name="target[{{ $otherType }}]" value="{{ $otherGroup['targetRun']?->id }}">
                    @endif
                @endforeach

                <div class="grid gap-3 lg:grid-cols-2">
                    <div class="border border-line bg-paper p-4">
                        <label for="base-run-{{ $type }}" class="block text-[11px] font-medium uppercase tracking-[0.12em] text-muted">
                            Baseline (defaults to previous run)
                        </label>
                        <select
                            id="base-run-{{ $type }}"
                            name="base[{{ $type }}]"
                            data-auto-compare
                            class="mt-2 w-full cursor-pointer border border-line bg-panel px-3 py-2 text-sm text-ink"
                        >
                            @foreach ($groupRuns as $run)
                                <option value="{{ $run->id }}" @selected($baseRun?->id === $run->id) title="#{{ $run->id }}">
                                    {{ $run->compareOptionLabel() }}
                                </option>
                            @endforeach
                        </select>
                        @if ($baseRun)
                            <dl class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                <div>
                                    <dt class="text-muted">Env</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ \App\Support\QaTargetEnvironments::label($baseRun->environment) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Pass rate</dt>
                                    <dd class="mt-0.5 font-mono tabular-nums text-ink">{{ number_format($baseRun->pass_rate, 1) }}%</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Gate</dt>
                                    <dd class="mt-0.5">
                                        <span class="inline-block px-1.5 py-0.5 font-mono text-[11px] font-semibold {{ $gateClass($baseRun->gate) }}">{{ $baseRun->gate }}</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Run id</dt>
                                    <dd class="mt-0.5 font-mono text-muted" title="#{{ $baseRun->id }}">#…{{ $baseRun->shortId() }}</dd>
                                </div>
                            </dl>
                        @endif
                    </div>

                    <div class="border border-line bg-paper p-4">
                        <label for="target-run-{{ $type }}" class="block text-[11px] font-medium uppercase tracking-[0.12em] text-muted">
                            Target (defaults to latest run)
                        </label>
                        <select
                            id="target-run-{{ $type }}"
                            name="target[{{ $type }}]"
                            data-auto-compare
                            class="mt-2 w-full cursor-pointer border border-line bg-panel px-3 py-2 text-sm text-ink"
                        >
                            @foreach ($groupRuns as $run)
                                <option value="{{ $run->id }}" @selected($targetRun?->id === $run->id) title="#{{ $run->id }}">
                                    {{ $run->compareOptionLabel() }}
                                </option>
                            @endforeach
                        </select>
                        @if ($targetRun)
                            <dl class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                <div>
                                    <dt class="text-muted">Env</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ \App\Support\QaTargetEnvironments::label($targetRun->environment) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Pass rate</dt>
                                    <dd class="mt-0.5 font-mono tabular-nums text-ink">{{ number_format($targetRun->pass_rate, 1) }}%</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Gate</dt>
                                    <dd class="mt-0.5">
                                        <span class="inline-block px-1.5 py-0.5 font-mono text-[11px] font-semibold {{ $gateClass($targetRun->gate) }}">{{ $targetRun->gate }}</span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Run id</dt>
                                    <dd class="mt-0.5 font-mono text-muted" title="#{{ $targetRun->id }}">#…{{ $targetRun->shortId() }}</dd>
                                </div>
                            </dl>
                        @endif
                    </div>
                </div>
            </form>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Comparison summary">
                <div class="border border-line bg-paper px-4 py-3">
                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Pass rate change</p>
                    <p class="mt-1 font-serif text-2xl tabular-nums {{ $rateDelta < 0 ? 'text-warn' : ($rateDelta > 0 ? 'text-fix' : 'text-ink') }}">
                        {{ $rateDelta > 0 ? '+' : '' }}{{ number_format($rateDelta, 2) }}%
                    </p>
                    <p class="mt-1 text-[11px] text-muted">
                        {{ number_format($baseRun->pass_rate, 1) }}% → {{ number_format($targetRun->pass_rate, 1) }}%
                    </p>
                </div>
                <div class="border border-line bg-paper px-4 py-3">
                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Duration change</p>
                    <p class="mt-1 font-serif text-2xl tabular-nums text-ink">
                        {{ $durDelta > 0 ? '+' : '' }}{{ $durDelta }}s
                    </p>
                    <p class="mt-1 text-[11px] text-muted">
                        {{ $baseRun->duration_seconds }}s → {{ $targetRun->duration_seconds }}s
                    </p>
                </div>
                <div class="border border-line bg-paper px-4 py-3">
                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">New regressions</p>
                    <p class="mt-1 font-serif text-2xl tabular-nums {{ $regressionCount > 0 ? 'text-warn' : 'text-fix' }}">
                        {{ $regressionCount }}
                    </p>
                    <p class="mt-1 text-[11px] text-muted">Suites that were clean, now failing</p>
                </div>
                <div class="border border-line bg-paper px-4 py-3">
                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Fixed / still failing</p>
                    <p class="mt-1 font-serif text-2xl tabular-nums text-ink">
                        <span class="text-fix">{{ $fixedCount }}</span>
                        <span class="text-muted">/</span>
                        <span class="{{ $persistentCount > 0 ? 'text-bug' : 'text-muted' }}">{{ $persistentCount }}</span>
                    </p>
                    <p class="mt-1 text-[11px] text-muted">Cleared vs still broken suites</p>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto border border-line">
                <table class="w-full min-w-[36rem] border-collapse text-left text-sm">
                    <caption class="sr-only">
                        Suite failure comparison between baseline #{{ $baseRun?->shortId() }} and target #{{ $targetRun?->shortId() }}
                    </caption>
                    <thead class="border-b border-line bg-paper text-[11px] uppercase tracking-[0.12em] text-muted">
                        <tr>
                            <th scope="col" class="px-3 py-2.5 font-medium">Suite</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium tabular-nums">Baseline fails</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium tabular-nums">Target fails</th>
                            <th scope="col" class="px-3 py-2.5 text-right font-medium">Change</th>
                            <th scope="col" class="px-3 py-2.5 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($diff['suite_rows'] as $row)
                            @php
                                $rowAccent = match ($row['category']) {
                                    'regression' => 'border-l-warn bg-warn/[0.04]',
                                    'fixed' => 'border-l-fix bg-fix/[0.04]',
                                    'persistent' => 'border-l-bug bg-bug/[0.04]',
                                    default => 'border-l-transparent',
                                };
                                $changeLabel = match (true) {
                                    $row['delta_failed'] > 0 => '+'.$row['delta_failed'],
                                    $row['delta_failed'] < 0 => (string) $row['delta_failed'],
                                    default => '—',
                                };
                                $changeClass = match (true) {
                                    $row['delta_failed'] > 0 => 'text-warn',
                                    $row['delta_failed'] < 0 => 'text-fix',
                                    default => 'text-muted',
                                };
                                $statusLabel = match ($row['category']) {
                                    'regression' => 'Regression',
                                    'fixed' => 'Fixed',
                                    'persistent' => 'Still failing',
                                    default => 'Clean',
                                };
                                $statusClass = match ($row['category']) {
                                    'regression' => 'bg-warn/15 text-warn',
                                    'fixed' => 'bg-fix-soft text-fix',
                                    'persistent' => 'bg-bug-soft text-bug',
                                    default => 'border border-line bg-paper text-muted',
                                };
                            @endphp
                            <tr class="border-l-2 {{ $rowAccent }}">
                                <th scope="row" class="px-3 py-2.5 font-medium text-ink">
                                    <span class="block">{{ $row['name'] }}</span>
                                    <span class="mt-0.5 block font-mono text-[11px] font-normal text-muted">
                                        Target {{ $row['target_passed'] }}/{{ $row['target_total'] }} passed
                                    </span>
                                </th>
                                <td class="px-3 py-2.5 text-right font-mono text-sm tabular-nums {{ $row['base_failed'] > 0 ? 'text-bug' : 'text-muted' }}">
                                    {{ $row['base_failed'] }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-sm tabular-nums {{ $row['target_failed'] > 0 ? 'font-semibold text-bug' : 'text-fix' }}">
                                    {{ $row['target_failed'] }}
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono text-sm tabular-nums {{ $changeClass }}">
                                    {{ $changeLabel }}
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-block px-2 py-0.5 text-[11px] font-medium {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endforeach

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="baseline-heading">
    <h3 id="baseline-heading" class="font-serif text-xl text-ink">Persistent Baseline Defects</h3>
    <p class="mt-1 text-sm text-muted">Open defects still tracked across runs (not treated as brand-new until closed).</p>
    <div class="mt-4 flex flex-col gap-2">
        @forelse ($baselineDefects as $defect)
            <div class="flex flex-wrap items-center justify-between gap-3 border border-line bg-paper px-4 py-3 text-sm">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-ink">{{ $defect->code }}</span>
                        @if ($defect->business_rule_id)
                            <span class="border border-line bg-panel px-1.5 py-0.5 font-mono text-[10px] text-muted">{{ $defect->business_rule_id }}</span>
                        @endif
                        <span class="border border-line bg-panel px-1.5 py-0.5 text-[10px] uppercase text-muted">{{ $defect->environment }}</span>
                    </div>
                    <p class="mt-1 text-ink">{{ $defect->title }}</p>
                </div>
                <span class="shrink-0 text-xs text-muted">{{ $defect->severity }} · {{ $defect->status }}</span>
            </div>
        @empty
            <p class="text-sm text-muted">No persistent baseline defects currently open.</p>
        @endforelse
    </div>
</section>

<script>
    (() => {
        const key = 'qaCompareScrollY';
        const saved = sessionStorage.getItem(key);

        if (saved !== null) {
            sessionStorage.removeItem(key);
            window.scrollTo(0, parseInt(saved, 10) || 0);
        }

        document.querySelectorAll('[data-auto-compare]').forEach((select) => {
            select.addEventListener('change', () => {
                sessionStorage.setItem(key, String(window.scrollY));
                select.form?.submit();
            });
        });
    })();
</script>
