@php
    $simulationMode = $simulationMode ?? config('qa.simulation_mode');
@endphp

@if ($simulationMode)
    <div class="border-b border-warn/40 bg-warn/10" role="status">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-2 text-xs leading-5 text-ink sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <span class="font-medium uppercase tracking-[0.14em] text-warn">Simulation mode</span>
                <span class="text-muted">
                    — Runner tiles and schedules execute the in-desk catalog (not live HTTP probes).
                </span>
            </div>
            <form method="POST" action="{{ route('qa-pilot.execution-mode.toggle', absolute: false) }}" class="shrink-0">
                @csrf
                <input type="hidden" name="mode" value="live">
                <button
                    type="submit"
                    class="border border-warn/50 bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:border-ink/40"
                >
                    Switch to live mode
                </button>
            </form>
        </div>
    </div>
@else
    <div class="border-b border-fix/40 bg-fix-soft" role="status">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-2 text-xs leading-5 text-ink sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <span class="font-medium uppercase tracking-[0.14em] text-fix">Live mode</span>
                <span class="text-muted">
                    @if (filled(config('qa.worker.cwd')) && is_dir(config('qa.worker.cwd')))
                        — Suite worker is active via PSLite (`{{ config('qa.worker.cwd') }}`): Full Deploy Check runs `pnpm test:deploy` against the selected target.
                    @else
                        — Suite worker is active with HTTP probes only. Set <code class="font-mono">QA_WORKER_CWD</code> to your PSLite checkout for full `pnpm test:deploy` suites.
                    @endif
                </span>
            </div>
            <form method="POST" action="{{ route('qa-pilot.execution-mode.toggle', absolute: false) }}" class="shrink-0">
                @csrf
                <input type="hidden" name="mode" value="simulation">
                <button
                    type="submit"
                    class="border border-fix/50 bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:border-ink/40"
                >
                    Switch to simulation mode
                </button>
            </form>
        </div>
    </div>
@endif
