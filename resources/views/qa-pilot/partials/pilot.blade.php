{{-- KPI Cards --}}
<section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" aria-label="Pilot KPIs">
    <div class="border border-line bg-panel p-4">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Suite Pass Rate</p>
        <p class="mt-1 font-serif text-2xl {{ $kpis['pass_rate'] >= 99.0 ? 'text-fix' : 'text-bug' }}">{{ number_format($kpis['pass_rate'], 2) }}%</p>
        <p class="mt-1 text-[11px] text-muted">Target &gt;= 99.0%</p>
    </div>

    <div class="border border-line bg-panel p-4">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Critical Escapes</p>
        <p class="mt-1 font-serif text-2xl {{ $kpis['critical_escapes'] === 0 ? 'text-fix' : 'text-warn' }}">{{ $kpis['critical_escapes'] }}</p>
        <p class="mt-1 text-[11px] text-muted">Target = 0</p>
    </div>

    <div class="border border-line bg-panel p-4">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Post-Deploy Time</p>
        <p class="mt-1 font-serif text-2xl {{ $kpis['verification_minutes'] <= 15 ? 'text-fix' : 'text-bug' }}">{{ $kpis['verification_minutes'] }} min</p>
        <p class="mt-1 text-[11px] text-muted">Target &lt;= 15 min</p>
    </div>

    <div class="border border-line bg-panel p-4">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted">PDF Compilation</p>
        <p class="mt-1 font-serif text-2xl text-fix">{{ $kpis['pdf_compilation_rate'] }}%</p>
        <p class="mt-1 text-[11px] text-muted">Target = 100%</p>
    </div>

    <div class="border border-line bg-panel p-4">
        <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Triage SLA</p>
        <p class="mt-1 font-serif text-2xl text-ink">{{ $kpis['sla_compliance'] }}%</p>
        <p class="mt-1 text-[11px] text-muted">Crit &lt;1h · Maj &lt;1d</p>
    </div>
</section>

{{-- Interactive 4-Week Milestone Tracker --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="milestones-heading">
    <h2 id="milestones-heading" class="font-serif text-2xl text-ink">4-Week QA Pilot Tracker</h2>
    <p class="mt-1 text-sm text-muted">Click any milestone to toggle completion status across Weeks 1–4.</p>

    <div class="mt-5 flex flex-col gap-5">
        @forelse ($milestones as $weekNumber => $weekItems)
            @php
                $doneCount = $weekItems->where('completed', true)->count();
                $totalCount = $weekItems->count();
                $pct = $totalCount > 0 ? (int) round(($doneCount / $totalCount) * 100) : 0;
            @endphp
            <div class="border border-line bg-paper p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-serif text-lg text-ink">{{ $weekItems->first()->week_title }}</h3>
                    <span class="font-mono text-xs text-muted">{{ $doneCount }}/{{ $totalCount }} ({{ $pct }}%)</span>
                </div>

                <div class="mt-2 h-1.5 w-full bg-line">
                    <div class="h-full bg-fix transition-all" style="width: {{ $pct }}%"></div>
                </div>

                <ul class="mt-3 divide-y divide-line">
                    @foreach ($weekItems as $item)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <form method="POST" action="{{ route('qa-pilot.milestones.toggle', ['milestone' => $item], false) }}" class="flex items-start gap-2.5">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center border {{ $item->completed ? 'border-fix bg-fix text-paper' : 'border-line bg-panel text-transparent' }}"
                                    aria-label="Toggle milestone"
                                >
                                    ✓
                                </button>
                                <span class="{{ $item->completed ? 'text-muted line-through' : 'text-ink' }}">{{ $item->title }}</span>
                            </form>
                            <span class="shrink-0 text-xs text-muted">{{ $item->owner }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-sm text-muted">No pilot milestones are stored for this desk yet.</p>
        @endforelse
    </div>
</section>
