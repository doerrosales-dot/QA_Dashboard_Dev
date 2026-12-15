@if ($cloudflareCount > 0)
    <div class="flex flex-col gap-2 border border-line bg-panel px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="text-sm">
            <span class="inline-block border border-bug/40 bg-bug-soft px-2 py-0.5 text-xs font-medium text-bug">
                Manual Browser Verification Required
            </span>
            <p class="mt-1.5 text-muted">
                Cloudflare Turnstile (<code class="text-ink">HTTP 403</code> / <code class="text-ink">cf-mitigated: challenge</code>) was flagged on automated headless probes. Excluded from site-crash blockers—verify in a standard browser session.
            </p>
        </div>
        <a href="{{ route('qa-pilot.index', ['tab' => 'signoff'], false) }}" class="shrink-0 border border-line bg-paper px-3 py-1.5 text-xs font-medium text-ink">
            Open Sign-Off
        </a>
    </div>
@endif

{{-- Environment Status Cards: Local, Dev/Staging, Live --}}
<section class="grid gap-4 md:grid-cols-3" aria-label="Environment statuses">
    @foreach ([
        'local' => ['Local', 'http://localhost:3000'],
        'dev' => ['Dev / Staging', 'Pre-deploy regression'],
        'live' => ['Live Production', 'https://www.plumbersstock.com'],
    ] as $envKey => [$envTitle, $envSubtitle])
        @php
            $envRun = $latestByEnv[$envKey] ?? null;
            $badge = match ($envRun?->gate) {
                'NO-GO' => 'bg-warn/15 text-warn',
                'CONDITIONAL' => 'bg-bug-soft text-bug',
                default => 'bg-fix-soft text-fix',
            };
        @endphp
        <div class="min-w-0 border border-line bg-panel p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="truncate text-xs font-medium uppercase tracking-[0.14em] text-muted">{{ $envTitle }}</p>
                @if ($envRun)
                    <span class="shrink-0 px-2 py-0.5 font-mono text-xs font-semibold {{ $badge }}">{{ $envRun->gate }}</span>
                @endif
            </div>
            <p class="mt-1 truncate font-mono text-[11px] text-muted" title="{{ $envSubtitle }}">{{ $envSubtitle }}</p>

            @if ($envRun)
                <p class="mt-3 font-serif text-3xl text-ink">{{ number_format($envRun->pass_rate, 2) }}%</p>
                <p class="mt-1 text-xs text-muted">
                    {{ $envRun->passed_tests }} / {{ $envRun->total_tests }} passed · {{ $envRun->duration_seconds }}s
                </p>
                <p class="mt-1 text-[11px] text-muted">
                    {{ \App\Support\ChinaTime::format($envRun->finished_at ?? $envRun->created_at) }}
                </p>
            @else
                <p class="mt-3 text-sm text-muted">No run recorded yet.</p>
            @endif
        </div>
    @endforeach
</section>

{{-- 7 Core Suites Breakdown --}}
@php
    $liveRun = $latestByEnv['live'];
@endphp
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="suites-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="suites-heading" class="font-serif text-2xl text-ink">7 Core Functional Suites (Live)</h2>
            <p class="mt-1 text-xs text-muted">Target pass rate &gt;= 99.0% across {{ \App\Services\QaDeployCheckPlan::assertionLabel() }} with expanded edge cases.</p>
        </div>
        <a href="{{ route('qa-pilot.index', ['tab' => 'runner'], false) }}" class="border border-ink bg-ink px-3 py-1.5 text-xs font-medium text-paper">
            Run Suite Now
        </a>
    </div>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-line text-xs uppercase tracking-[0.14em] text-muted">
                    <th class="py-2 pr-4 font-medium">Suite</th>
                    <th class="py-2 pr-4 font-medium">Passed</th>
                    <th class="py-2 pr-4 font-medium">Failed</th>
                    <th class="py-2 pr-4 font-medium">Pass Rate</th>
                    <th class="py-2 pr-4 font-medium">Duration</th>
                    <th class="py-2 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($liveRun?->suites_json ?? [] as $suite)
                    @php
                        $rate = $suite['total'] > 0 ? round(($suite['passed'] / $suite['total']) * 100, 1) : 100;
                    @endphp
                    <tr>
                        <td class="py-2.5 pr-4 font-medium text-ink">{{ $suite['name'] }}</td>
                        <td class="py-2.5 pr-4 text-muted">{{ $suite['passed'] }} / {{ $suite['total'] }}</td>
                        <td class="py-2.5 pr-4 {{ $suite['failed'] > 0 ? 'font-medium text-bug' : 'text-muted' }}">{{ $suite['failed'] }}</td>
                        <td class="py-2.5 pr-4 font-mono text-xs text-ink">{{ number_format($rate, 1) }}%</td>
                        <td class="py-2.5 pr-4 text-xs text-muted">{{ $suite['duration'] }}s</td>
                        <td class="py-2.5">
                            @if ($suite['failed'] === 0)
                                <span class="bg-fix-soft px-2 py-0.5 text-xs font-medium text-fix">PASS</span>
                            @elseif ($suite['status'] === 'major')
                                <span class="bg-bug-soft px-2 py-0.5 text-xs font-medium text-bug">MAJOR</span>
                            @else
                                <span class="border border-line bg-paper px-2 py-0.5 text-xs text-muted">MINOR</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Playwright Smoke & Link Crawl Health --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="playwright-heading">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="playwright-heading" class="font-serif text-xl text-ink">Playwright Live Smoke &amp; Link Crawl</h2>
            <p class="mt-1 text-xs text-muted">Monitors HTTP status, ChunkLoadError / Next.js client exceptions, soft-404s, and header/nav/footer links.</p>
        </div>
        @if ($latestPlaywright)
            <span class="bg-fix-soft px-2.5 py-1 font-mono text-xs font-semibold text-fix">
                {{ $latestPlaywright->passed_tests }}/{{ $latestPlaywright->total_tests }} HEALTHY
            </span>
        @endif
    </div>
    @if ($latestPlaywright)
        <pre class="mt-3 overflow-x-auto border border-line bg-paper p-3 font-mono text-xs leading-5 text-ink">{{ $latestPlaywright->log_output }}</pre>
    @endif
</section>

{{-- Flake Intelligence (Last 10 Runs) --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="flake-heading">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="flake-heading" class="font-serif text-xl text-ink">Flake Intelligence (Last 10 Runs)</h2>
            <p class="mt-0.5 text-xs text-muted">Per-suite failure consistency across recent runs to separate intermittent flakes from real regressions.</p>
        </div>
        <a href="{{ route('qa-pilot.index', ['tab' => 'compare'], false) }}" class="text-xs font-medium text-ink underline underline-offset-4">
            Open Run Comparison
        </a>
    </div>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-line bg-panel text-[11px] uppercase tracking-[0.12em] text-muted">
                <tr>
                    <th class="px-3 py-2">Suite</th>
                    <th class="px-3 py-2">Runs Tracked</th>
                    <th class="px-3 py-2">Runs with Failures</th>
                    <th class="px-3 py-2">Failure / Flake Rate</th>
                    <th class="px-3 py-2">Classification</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($flakeStats as $row)
                    <tr>
                        <td class="px-3 py-2 font-medium text-ink">{{ $row['suite'] }}</td>
                        <td class="px-3 py-2 font-mono text-muted">{{ $row['runs'] }}</td>
                        <td class="px-3 py-2 font-mono text-ink">{{ $row['failures'] }}</td>
                        <td class="px-3 py-2 font-mono {{ $row['flake_rate'] > 0 ? 'text-bug' : 'text-fix' }}">{{ number_format($row['flake_rate'], 1) }}%</td>
                        <td class="px-3 py-2 text-muted">{{ $row['classification'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
