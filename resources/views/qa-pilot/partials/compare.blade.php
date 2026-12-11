<section class="border border-line bg-panel px-5 py-5" aria-labelledby="compare-heading">
    <h2 id="compare-heading" class="font-serif text-2xl text-ink">Run Comparison &amp; Regression Diff</h2>
    <p class="mt-1 text-xs text-muted">
        Comparisons are separated by suite category so each run is only compared against runs of the same type (e.g., Deploy Check vs. Deploy Check, Chunk Check vs. Chunk Check).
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
    @endphp

    <section class="border border-line bg-panel px-5 py-5" aria-labelledby="compare-{{ $type }}-heading">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
            <div>
                <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-muted">{{ $type }}</p>
                <h3 id="compare-{{ $type }}-heading" class="mt-0.5 font-serif text-xl text-ink">{{ $group['label'] }}</h3>
            </div>
            <span class="border border-line bg-paper px-2.5 py-1 font-mono text-xs text-muted">
                {{ $groupRuns->count() }} {{ $groupRuns->count() === 1 ? 'run' : 'runs' }}
            </span>
        </div>

        @if ($groupRuns->count() < 2)
            <p class="mt-3 border border-line bg-paper px-3.5 py-2.5 text-xs text-muted">
                Only 1 run recorded for <strong>{{ $group['label'] }}</strong> (#{{ $targetRun->id }} · {{ strtoupper($targetRun->environment) }} · {{ number_format($targetRun->pass_rate, 2) }}%). Run this suite again to compare against a previous baseline.
            </p>
        @else
            <form method="GET" action="{{ route('qa-pilot.index', absolute: false) }}" class="mt-4 grid gap-3 sm:grid-cols-2 sm:items-end">
                <input type="hidden" name="tab" value="compare">
                @foreach ($compareGroups as $otherType => $otherGroup)
                    @if ($otherType !== $type)
                        <input type="hidden" name="base[{{ $otherType }}]" value="{{ $otherGroup['baseRun']?->id }}">
                        <input type="hidden" name="target[{{ $otherType }}]" value="{{ $otherGroup['targetRun']?->id }}">
                    @endif
                @endforeach

                <div>
                    <label for="base-run-{{ $type }}" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Baseline Run</label>
                    <select id="base-run-{{ $type }}" name="base[{{ $type }}]" data-auto-compare class="mt-1 w-full cursor-pointer border border-line bg-paper px-2.5 py-2 text-xs text-ink">
                        @foreach ($groupRuns as $run)
                            <option value="{{ $run->id }}" @selected($baseRun?->id === $run->id)>
                                #{{ $run->id }} · {{ strtoupper($run->environment) }} ({{ number_format($run->pass_rate, 2) }}% · {{ $run->gate }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="target-run-{{ $type }}" class="block text-[11px] uppercase tracking-[0.12em] text-muted">Target Run</label>
                    <select id="target-run-{{ $type }}" name="target[{{ $type }}]" data-auto-compare class="mt-1 w-full cursor-pointer border border-line bg-paper px-2.5 py-2 text-xs text-ink">
                        @foreach ($groupRuns as $run)
                            <option value="{{ $run->id }}" @selected($targetRun?->id === $run->id)>
                                #{{ $run->id }} · {{ strtoupper($run->environment) }} ({{ number_format($run->pass_rate, 2) }}% · {{ $run->gate }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>

            <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="border border-line bg-paper p-3.5">
                    <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Pass Rate Delta</dt>
                    <dd class="mt-1 font-serif text-2xl {{ $rateDelta < 0 ? 'text-warn' : ($rateDelta > 0 ? 'text-fix' : 'text-ink') }}">
                        {{ $rateDelta > 0 ? '+' : '' }}{{ number_format($rateDelta, 2) }}%
                    </dd>
                </div>
                <div class="border border-line bg-paper p-3.5">
                    <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Duration Delta</dt>
                    <dd class="mt-1 font-serif text-2xl text-ink">
                        {{ $durDelta > 0 ? '+' : '' }}{{ $durDelta }}s
                    </dd>
                </div>
                <div class="border border-line bg-paper p-3.5">
                    <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">New Regressions</dt>
                    <dd class="mt-1 font-serif text-2xl {{ count($diff['regressions']) > 0 ? 'text-warn' : 'text-fix' }}">
                        {{ count($diff['regressions']) }}
                    </dd>
                </div>
                <div class="border border-line bg-paper p-3.5">
                    <dt class="text-[11px] uppercase tracking-[0.14em] text-muted">Fixed Issues</dt>
                    <dd class="mt-1 font-serif text-2xl text-fix">{{ count($diff['fixed']) }}</dd>
                </div>
            </dl>

            <div class="mt-4 overflow-x-auto border border-line bg-paper">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-line bg-panel text-[11px] uppercase tracking-[0.12em] text-muted">
                        <tr>
                            <th class="px-3 py-2.5">Suite</th>
                            <th class="px-3 py-2.5">Baseline (#{{ $baseRun?->id }})</th>
                            <th class="px-3 py-2.5">Target (#{{ $targetRun?->id }})</th>
                            <th class="px-3 py-2.5">Failure Delta</th>
                            <th class="px-3 py-2.5">Category</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($diff['suite_rows'] as $row)
                            <tr>
                                <td class="px-3 py-2.5 font-medium text-ink">{{ $row['name'] }}</td>
                                <td class="px-3 py-2.5 font-mono text-muted">{{ $row['base_passed'] }}/{{ $row['base_total'] }} ({{ $row['base_failed'] }} fail)</td>
                                <td class="px-3 py-2.5 font-mono text-ink">{{ $row['target_passed'] }}/{{ $row['target_total'] }} ({{ $row['target_failed'] }} fail)</td>
                                <td class="px-3 py-2.5 font-mono {{ $row['delta_failed'] > 0 ? 'text-warn' : ($row['delta_failed'] < 0 ? 'text-fix' : 'text-muted') }}">
                                    {{ $row['delta_failed'] > 0 ? '+' : '' }}{{ $row['delta_failed'] }}
                                </td>
                                <td class="px-3 py-2.5">
                                    @if ($row['category'] === 'regression')
                                        <span class="bg-warn/15 px-2 py-0.5 text-[11px] font-medium text-warn">New Regression</span>
                                    @elseif ($row['category'] === 'fixed')
                                        <span class="bg-fix-soft px-2 py-0.5 text-[11px] font-medium text-fix">Fixed</span>
                                    @elseif ($row['category'] === 'persistent')
                                        <span class="bg-bug-soft px-2 py-0.5 text-[11px] font-medium text-bug">Persistent Baseline</span>
                                    @else
                                        <span class="text-muted">Unchanged</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endforeach

{{-- Persistent Baseline Defects --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="baseline-heading">
    <h3 id="baseline-heading" class="font-serif text-xl text-ink">Persistent Baseline Defects</h3>
    <p class="mt-1 text-xs text-muted">Known open defects tracked across runs (excluded from false-positive regression alerts until fixed).</p>
    <div class="mt-3 flex flex-col gap-2">
        @forelse ($baselineDefects as $defect)
            <div class="flex flex-wrap items-center justify-between gap-2 border border-line bg-paper px-3.5 py-2.5 text-xs">
                <div>
                    <span class="font-mono font-semibold text-ink">{{ $defect->code }}</span>
                    @if ($defect->business_rule_id)
                        <span class="ml-1.5 border border-line bg-panel px-1.5 py-0.5 font-mono text-[10px] text-muted">{{ $defect->business_rule_id }}</span>
                    @endif
                    <span class="ml-2 text-ink">{{ $defect->title }}</span>
                </div>
                <span class="text-muted">{{ $defect->severity }} · {{ $defect->status }}</span>
            </div>
        @empty
            <p class="text-xs text-muted">No persistent baseline defects currently open.</p>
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
