@if ($simulationMode ?? config('qa.simulation_mode'))
    <div class="border-b border-warn/40 bg-warn/10" role="status">
        <div class="mx-auto max-w-6xl px-4 py-2 text-xs leading-5 text-ink sm:px-6">
            <span class="font-medium uppercase tracking-[0.14em] text-warn">Simulation mode</span>
            <span class="text-muted">
                — Runner tiles and schedules execute the in-desk catalog (not live pnpm/Playwright).
                Set <code class="font-mono">QA_SIMULATION_MODE=false</code> only after a real suite worker is wired.
            </span>
        </div>
    </div>
@endif
