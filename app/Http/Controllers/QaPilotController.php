<?php

namespace App\Http\Controllers;

use App\Models\QaAuditLog;
use App\Models\QaDefect;
use App\Models\QaPilotMilestone;
use App\Models\QaScheduledJob;
use App\Models\QaSignOff;
use App\Models\QaTestRun;
use App\Models\QaWebhookRule;
use App\Services\QaSuiteRunner;
use App\Services\QaWebhookDispatcher;
use App\Services\QaWorkerHealth;
use App\Services\SimplePdfBuilder;
use App\Support\DeskActor;
use App\Support\QaExecutionMode;
use App\Support\QaTargetEnvironments;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QaPilotController extends Controller
{
    public function index(Request $request, QaWorkerHealth $workerHealth): View|RedirectResponse
    {
        $tab = $request->string('tab')->toString();

        if ($tab === 'diagnostics') {
            return redirect()->to(route('diagnostics.index', absolute: false));
        }

        $allowedTabs = ['overview', 'runner', 'compare', 'defects', 'artifacts', 'signoff', 'alerts', 'pilot', 'guide'];

        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $selectedEnv = QaTargetEnvironments::normalize($request->string('env')->toString());

        $runs = QaTestRun::query()->latest('started_at')->latest('id')->get();
        $latestByEnv = [];
        foreach (QaTargetEnvironments::keys() as $envKey) {
            $latestByEnv[$envKey] = $runs->first(
                fn (QaTestRun $r): bool => $r->environment === $envKey && $r->runner_type === 'deploy_check'
            );
        }

        $latestPlaywright = $runs->first(fn (QaTestRun $r): bool => $r->runner_type === 'playwright_smoke');
        $defects = QaDefect::query()->latest('id')->get();
        $signOffs = QaSignOff::query()->latest('signed_at')->latest('id')->get();
        $milestones = QaPilotMilestone::query()->orderBy('week')->orderBy('id')->get()->groupBy('week');
        $schedules = QaScheduledJob::query()->orderBy('id')->get();
        $auditLogs = QaAuditLog::query()->latest('id')->limit(30)->get();
        $webhooks = QaWebhookRule::query()->orderBy('id')->get();

        $openDefects = $defects->filter(fn (QaDefect $d): bool => $d->status !== 'Verified Closed' && ! $d->cloudflare_flagged);
        $openCritical = $openDefects->where('severity', 'Critical')->count();
        $openMajor = $openDefects->where('severity', 'Major')->count();
        $openMinor = $openDefects->where('severity', 'Minor')->count();
        $cloudflareCount = $defects->where('cloudflare_flagged', true)->where('status', '!=', 'Verified Closed')->count();

        $computedGate = QaTestRun::computeGate($openCritical, $openMajor);
        $liveRun = $latestByEnv['live'];

        $totalTracked = $defects->filter(fn (QaDefect $d): bool => in_array($d->severity, ['Critical', 'Major'], true))->count();
        $onTimeTracked = $defects->filter(function (QaDefect $d): bool {
            if (! in_array($d->severity, ['Critical', 'Major'], true)) {
                return false;
            }

            return $d->status === 'Verified Closed' || $d->sla_due_at === null || $d->sla_due_at->isFuture();
        })->count();

        $kpis = [
            'pass_rate' => $liveRun ? $liveRun->pass_rate : 100.0,
            'critical_escapes' => $openCritical,
            'verification_minutes' => $liveRun ? max(1, (int) ceil($liveRun->duration_seconds / 60)) : 3,
            'pdf_compilation_rate' => 100,
            'sla_compliance' => $totalTracked > 0 ? (int) round(($onTimeTracked / $totalTracked) * 100) : 100,
        ];

        // Run Comparison & Regression Diff grouped strictly by runner_type
        $runnerLabels = [
            'deploy_check' => 'Full Deploy Check (7 Core Suites)',
            'playwright_smoke' => 'Playwright Live Smoke & Link Crawl',
            'chunk_check' => 'No-Cache ChunkLoadError & Asset Integrity',
            'seo_redirect_check' => 'SEO, Legacy Redirects & HTTP 410 Check',
            'compile_pdf' => 'Compile Failed Tests PDF',
        ];

        $baseSelection = $request->input('base', []);
        $targetSelection = $request->input('target', []);
        $compareGroups = [];

        foreach ($runnerLabels as $runnerType => $runnerLabel) {
            // Newest first so index 0 = latest (target default), index 1 = previous (baseline default).
            $typeRuns = $runs
                ->where('runner_type', $runnerType)
                ->sortByDesc(fn (QaTestRun $run): string => ($run->started_at?->format('YmdHis') ?? '0').'-'.$run->id)
                ->values();

            if ($typeRuns->isEmpty()) {
                continue;
            }

            $latestRun = $typeRuns->get(0);
            $previousRun = $typeRuns->get(1) ?? $latestRun;

            $selectedTargetId = is_array($targetSelection) ? (string) ($targetSelection[$runnerType] ?? '') : '';
            $selectedBaseId = is_array($baseSelection) ? (string) ($baseSelection[$runnerType] ?? '') : '';

            $groupTarget = ($selectedTargetId !== '' ? $typeRuns->firstWhere('id', $selectedTargetId) : null)
                ?? $latestRun;
            $groupBase = ($selectedBaseId !== '' ? $typeRuns->firstWhere('id', $selectedBaseId) : null)
                ?? $previousRun;

            $compareGroups[$runnerType] = [
                'type' => $runnerType,
                'label' => $runnerLabel,
                'runs' => $typeRuns,
                'baseRun' => $groupBase,
                'targetRun' => $groupTarget,
                'diff' => $this->buildRunDiff($groupBase, $groupTarget, $defects),
            ];
        }

        $baselineDefects = $defects
            ->where('status', '!=', 'Verified Closed')
            ->where('cloudflare_flagged', false)
            ->values();

        $flakeStats = $this->buildFlakeStats($runs->take(10), $defects);

        return view('qa-pilot.index', [
            'tab' => $tab,
            'selectedEnv' => $selectedEnv,
            'runs' => $runs,
            'latestByEnv' => $latestByEnv,
            'latestPlaywright' => $latestPlaywright,
            'defects' => $defects,
            'signOffs' => $signOffs,
            'milestones' => $milestones,
            'schedules' => $schedules,
            'auditLogs' => $auditLogs,
            'webhooks' => $webhooks,
            'compareGroups' => $compareGroups,
            'baselineDefects' => $baselineDefects,
            'flakeStats' => $flakeStats,
            'computedGate' => $computedGate,
            'openCritical' => $openCritical,
            'openMajor' => $openMajor,
            'openMinor' => $openMinor,
            'cloudflareCount' => $cloudflareCount,
            'kpis' => $kpis,
            'simulationMode' => QaExecutionMode::isSimulation(),
            'workerHealth' => $workerHealth->report(),
        ]);
    }

    public function toggleExecutionMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in(['simulation', 'live'])],
        ]);

        $simulation = $validated['mode'] === 'simulation';
        QaExecutionMode::setSimulation($simulation);

        $label = $simulation ? 'Simulation mode' : 'Live mode';

        return redirect()
            ->back(fallback: route('qa-pilot.index', absolute: false))
            ->with('status', $label.' is now active for this session.');
    }

    public function streamRun(Request $request, QaSuiteRunner $runner, QaWebhookDispatcher $webhooks): StreamedResponse
    {
        $env = $request->string('environment')->toString();
        $runnerKey = $request->string('runner')->toString();
        $cacheMode = $request->string('cache_mode')->toString() === 'no-cache' ? 'no-cache' : 'normal';

        return response()->stream(function () use ($env, $runnerKey, $cacheMode, $runner, $webhooks): void {
            // Full deploy checks run for many minutes; keep the SSE worker alive after the
            // browser tabs away and prevent PHP from aborting mid-suite.
            ignore_user_abort(true);
            set_time_limit(0);

            $send = function (string $event, array $payload): void {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            };

            $result = $runner->run(
                $env,
                $runnerKey,
                $cacheMode,
                onLog: fn (string $line) => $send('log', ['line' => $line]),
            );

            $simulation = (bool) ($result['simulation'] ?? QaExecutionMode::isSimulation());

            $run = $runner->persist($result);
            $webhooks->dispatchForRun($run);

            $notice = $runner->lastTriageNotice();
            if ($notice !== null) {
                $send('log', ['line' => $notice]);
            }

            $triage = $runner->lastTriageSummary();

            $send('done', [
                'id' => $run->id,
                'gate' => $run->gate,
                'pass_rate' => $run->pass_rate,
                'passed' => $run->passed_tests,
                'total' => $run->total_tests,
                'simulation' => $simulation,
                'defects_logged' => $triage['created'] + $triage['reopened'],
                'defects_linked' => $triage['linked'],
            ]);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function storeDefect(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'business_rule_id' => ['nullable', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:200'],
            'suite' => ['required', 'string', 'max:60'],
            'environment' => ['required', 'in:'.QaTargetEnvironments::validationIn()],
            'url' => ['required', 'string', 'max:255'],
            'http_status' => ['nullable', 'integer', 'min:100', 'max:599'],
            'expected' => ['required', 'string', 'max:1000'],
            'actual' => ['required', 'string', 'max:1000'],
            'stack_trace' => ['nullable', 'string', 'max:4000'],
            'steps_to_replicate' => ['nullable', 'string', 'max:3000'],
            'root_cause' => ['nullable', 'string', 'max:1000'],
            'recommended_fix' => ['nullable', 'string', 'max:2000'],
            'severity' => ['required', 'in:Critical,Major,Minor'],
            'ownership' => ['required', 'in:Frontend - PSLite,Backend / API,Edge / CDN / Nginx'],
            'cloudflare_flagged' => ['nullable', 'boolean'],
        ]);

        $slaDueAt = match ($validated['severity']) {
            'Critical' => now()->addHour(),
            'Major' => now()->addDay(),
            default => null,
        };

        $defect = QaDefect::query()->create([
            ...$validated,
            'status' => 'Open',
            'cloudflare_flagged' => (bool) ($validated['cloudflare_flagged'] ?? false),
            'sla_due_at' => $slaDueAt,
        ]);

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'defect.created',
            "Logged defect {$defect->code} ({$defect->severity}, {$defect->ownership})",
            'QaDefect',
            $defect->id,
            $defect->title
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'defects'], false))
            ->with('status', 'Defect logged for triage.');
    }

    public function updateDefect(Request $request, QaDefect $defect): RedirectResponse
    {
        $validated = $request->validate([
            'business_rule_id' => ['nullable', 'string', 'max:40'],
            'severity' => ['required', 'in:Critical,Major,Minor'],
            'ownership' => ['required', 'in:Frontend - PSLite,Backend / API,Edge / CDN / Nginx'],
            'status' => ['required', 'in:Open,In Progress,Ready for Re-Test,Verified Closed'],
            'steps_to_replicate' => ['nullable', 'string', 'max:3000'],
            'root_cause' => ['nullable', 'string', 'max:1000'],
            'recommended_fix' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['severity'] !== $defect->severity) {
            $defect->sla_due_at = match ($validated['severity']) {
                'Critical' => now()->addHour(),
                'Major' => now()->addDay(),
                default => null,
            };
        }

        $defect->fill($validated);
        $defect->save();

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'defect.updated',
            "Updated {$defect->code}: {$defect->severity} · {$defect->ownership} · {$defect->status}",
            'QaDefect',
            $defect->id,
            $defect->root_cause
        );

        $returnTab = $request->string('return_tab')->toString();

        if ($returnTab === 'diagnostics_page' || $returnTab === 'diagnostics') {
            return redirect()
                ->to(route('diagnostics.index', absolute: false))
                ->with('status', "Updated diagnosis for {$defect->code}.");
        }

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'defects'], false))
            ->with('status', "Updated {$defect->code}.");
    }

    public function uploadDefectScreenshot(Request $request, QaDefect $defect): RedirectResponse
    {
        $request->validate([
            'screenshot' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ]);

        if (is_string($defect->screenshot_path) && str_starts_with($defect->screenshot_path, 'qa-screenshots/')) {
            Storage::disk('local')->delete($defect->screenshot_path);
        }

        $path = $request->file('screenshot')->store('qa-screenshots', 'local');
        $defect->screenshot_path = $path;
        $defect->save();

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'defect.screenshot_uploaded',
            "Uploaded screenshot for {$defect->code}",
            'QaDefect',
            $defect->id
        );

        return redirect()
            ->to(route('diagnostics.index', absolute: false))
            ->with('status', "Screenshot attached to {$defect->code}.");
    }

    public function defectScreenshot(QaDefect $defect): StreamedResponse
    {
        abort_unless(
            is_string($defect->screenshot_path)
            && str_starts_with($defect->screenshot_path, 'qa-screenshots/')
            && Storage::disk('local')->exists($defect->screenshot_path),
            404
        );

        return Storage::disk('local')->response($defect->screenshot_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeSignOff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'release_tag' => ['required', 'string', 'max:80'],
            'environment' => ['required', Rule::in(['dev', 'live', 'live_www'])],
            'reviewer_name' => ['required', 'string', 'max:120'],
            'decision' => ['required', 'in:GO,CONDITIONAL,NO-GO'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $signOff = QaSignOff::query()->create([
            'release_tag' => $validated['release_tag'],
            'environment' => $validated['environment'],
            'reviewer_name' => $validated['reviewer_name'],
            'decision' => $validated['decision'],
            'checklist_json' => [
                'express_wallets' => $request->boolean('express_wallets'),
                'standard_checkout' => $request->boolean('standard_checkout'),
                'freight_liftgate' => $request->boolean('freight_liftgate'),
                'cloudflare_browser' => $request->boolean('cloudflare_browser'),
            ],
            'notes' => $validated['notes'] ?? null,
            'signed_at' => now(),
        ]);

        $actorRole = in_array($request->string('reviewer_role')->toString(), QaAuditLog::ROLES, true)
            ? $request->string('reviewer_role')->toString()
            : 'Ops Approver';

        QaAuditLog::record(
            $validated['reviewer_name'],
            $actorRole,
            'signoff.recorded',
            "Recorded {$validated['decision']} sign-off for {$validated['release_tag']} ({$validated['environment']})",
            'QaSignOff',
            $signOff->id,
            $validated['notes'] ?? null
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'signoff'], false))
            ->with('status', 'Manual release sign-off recorded.');
    }

    public function toggleMilestone(QaPilotMilestone $milestone): RedirectResponse
    {
        $milestone->completed = ! $milestone->completed;
        $milestone->completed_at = $milestone->completed ? now() : null;
        $milestone->save();

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'milestone.toggled',
            ($milestone->completed ? 'Completed' : 'Reopened')." Week {$milestone->week} milestone: {$milestone->title}",
            'QaPilotMilestone',
            $milestone->id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'pilot'], false))
            ->with('status', 'Pilot milestone updated.');
    }

    public function postDeploymentPdf(SimplePdfBuilder $pdf): Response
    {

        $liveRun = QaTestRun::query()->where('environment', 'live')->where('runner_type', 'deploy_check')->latest('started_at')->first()
            ?? QaTestRun::query()->latest('started_at')->first();
        $defects = QaDefect::query()->where('status', '!=', 'Verified Closed')->latest('id')->get();
        $latestSignOff = QaSignOff::query()->latest('signed_at')->first();

        $totalCases = (int) ($liveRun?->total_tests ?? 0);
        $passedCases = (int) ($liveRun?->passed_tests ?? 0);
        $failedCases = (int) ($liveRun?->failed_tests ?? 0);
        $gate = $liveRun?->gate ?? 'GO';
        $verdict = $failedCases > 0 ? "Failed ({$gate})" : "Passed ({$gate})";
        $exitCode = $failedCases > 0 ? '1' : '0';

        $lines = [
            '## Executive summary',
            'KV:Field|Value',
            '---',
            'KV:Report type|Deploy Check (7 Core Suites + Live HTTP)',
            'KV:Environment|'.strtoupper($liveRun?->environment ?? 'live').' (Production)',
            'KV:Target URL|https://www.plumbersstock.com',
            'KV:Scope|pnpm run test:deploy (Login, Registration, Search, Category, Checkout, Orders, Navigation)',
            'KV:Generated (UTC)|'.now('UTC')->toIso8601String(),
            'KV:Exit code|'.$exitCode,
            'KV:Overall verdict|'.$verdict,
            'KV:Cases run|'.(string) $totalCases,
            'KV:Passed|'.(string) $passedCases,
            'KV:Failed|'.(string) $failedCases,
            'KV:Skipped / pending|0',
            'KV:Pass rate|'.number_format((float) ($liveRun?->pass_rate ?? 100), 2).'%',
            'KV:Duration|'.($liveRun?->duration_seconds ?? 0).'s',
            'KV:Cloudflare challenge|'.(($liveRun?->cloudflare_challenged ?? false) ? 'Flagged (Manual browser verification required)' : 'None'),
            '',
            $failedCases > 0
                ? "QA attention required: {$failedCases} case(s) Failed. Review Findings below before sign-off."
                : 'All automated cases in this suite Passed. No open findings from this run.',
            '',
            '## Scope & method',
            'This report is for QA sign-off on the automated deploy check suite listed above.',
            'Required target: PlumbersStock Live (https://www.plumbersstock.com) for HTTP probes unless overridden with --dev, --local, or --base-url=.',
            'In scope: All 7 core functional suites (Login, Registration, Search, Category, Checkout, Orders, Navigation) plus Live HTTP reachability probes.',
            'Out of scope: Full browser E2E payment capture, visual pixel QA, and Cloudflare human-verified wallet flows (tracked under Manual Sign-Off).',
            'How this run was produced: pnpm run test:deploy',
            '',
            '## Pass / Failed summary',
            'TH:ID|Pass/Failed|Description',
            '---',
        ];

        foreach ($liveRun?->suites_json ?? [] as $idx => $suite) {
            $suiteId = sprintf('DEPLOY-%02d', $idx + 1);
            $suiteStatus = ((int) ($suite['failed'] ?? 0)) > 0 ? 'Failed' : 'Passed';
            $lines[] = sprintf(
                'TR:%s|%s|%s - %d/%d passed (%d failed, %ds)',
                $suiteId,
                $suiteStatus,
                $suite['name'],
                $suite['passed'],
                $suite['total'],
                $suite['failed'],
                $suite['duration']
            );
        }

        if ($defects->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Failed cases';
            $lines[] = 'TH:ID|Pass/Failed|Description';
            $lines[] = '---';

            foreach ($defects as $defect) {
                $lines[] = sprintf(
                    'TR:%s|%s|%s (%s)',
                    $defect->code,
                    $defect->cloudflare_flagged ? 'Flagged' : 'Failed',
                    $defect->title,
                    $defect->severity
                );
            }
        }

        $lines[] = '';
        $lines[] = '## Findings';

        if ($defects->isEmpty()) {
            $lines[] = 'No failed findings for this run.';
        } else {
            $lines[] = 'Each finding includes the URL where the issue shows up and the steps to replicate it, plus expected vs actual, root cause, and recommended QA follow-up.';

            foreach ($defects as $index => $defect) {
                $lines[] = '';
                $lines[] = sprintf('### Finding %d: %s - %s', $index + 1, $defect->code, $defect->title);
                $lines[] = 'KV:Field|Detail';
                $lines[] = '---';
                $lines[] = 'KV:Status|'.($defect->cloudflare_flagged ? 'Manual Browser Verification Required' : $defect->status);
                $lines[] = 'KV:Severity|'.$defect->severity;
                $lines[] = 'KV:Business Rule|'.($defect->business_rule_id ?: 'N/A');
                $lines[] = 'KV:Area / Suite|'.$defect->suite;
                $lines[] = 'KV:URL|'.$defect->url;
                $lines[] = 'KV:HTTP Status|'.($defect->http_status ? 'HTTP '.$defect->http_status : 'UI / Client');
                $lines[] = 'KV:Ownership|'.$defect->ownership;
                $lines[] = 'KV:SLA|'.$defect->slaLabel();
                $lines[] = 'Summary: '.$defect->title;
                $lines[] = '### Steps to replicate';

                if ($defect->steps_to_replicate) {
                    foreach (explode("\n", $defect->steps_to_replicate) as $stepLine) {
                        $lines[] = trim($stepLine);
                    }
                } else {
                    $lines[] = '1. Open '.$defect->url.'.';
                    $lines[] = '2. Observe the page response and DevTools -> Network status.';
                }

                $lines[] = '### Expected';
                $lines[] = $defect->expected;
                $lines[] = '### Actual';
                $lines[] = $defect->actual;

                if ($defect->root_cause) {
                    $lines[] = '### Possible cause';
                    $lines[] = $defect->root_cause;
                }

                if ($defect->recommended_fix) {
                    $lines[] = '### Recommended QA follow-up / fix';
                    $lines[] = $defect->recommended_fix;
                }
            }
        }

        if ($latestSignOff !== null) {
            $lines[] = '';
            $lines[] = '## Latest manual release sign-off';
            $lines[] = 'KV:Release tag|'.$latestSignOff->release_tag.' ('.strtoupper($latestSignOff->environment).')';
            $lines[] = 'KV:Decision|'.$latestSignOff->decision;
            $lines[] = 'KV:Reviewer|'.$latestSignOff->reviewer_name;
            $lines[] = 'KV:Signed at|'.$latestSignOff->signed_at->timezone('UTC')->toIso8601String();

            if ($latestSignOff->notes) {
                $lines[] = 'KV:Notes|'.$latestSignOff->notes;
            }
        }

        $lines[] = '';
        $lines[] = '## Recommended improvements';
        $lines[] = 'Resolve or waive each Finding before QA sign-off; attach Console/Network evidence for product defects.';
        $lines[] = 'Re-run after fixes against Live: pnpm run test:deploy.';
        $lines[] = 'Pair with navigation and smoke checks: pnpm test:navigation and pnpm run test:e2e:live.';
        $lines[] = 'Add or refresh regression coverage for any newly discovered edge cases from this run.';

        $binary = $pdf->build(
            'Deploy Check Test Results Report - QA',
            'Rules, validations, exceptions, and checkout outcomes',
            $lines
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="post-deployment-report-latest.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function failedTestsPdf(SimplePdfBuilder $pdf): Response
    {

        $defects = QaDefect::query()->where('status', '!=', 'Verified Closed')->latest('id')->get();
        $lines = [
            '## Executive summary',
            'KV:Field|Value',
            '---',
            'KV:Report type|Compiled Failed Tests (QA-PS-001)',
            'KV:Environment|Live (Production)',
            'KV:Target URL|https://www.plumbersstock.com',
            'KV:Generated (UTC)|'.now('UTC')->toIso8601String(),
            'KV:Overall verdict|'.($defects->isEmpty() ? 'Passed' : 'Failed'),
            'KV:Active findings|'.(string) $defects->count(),
            '',
            $defects->isEmpty()
                ? 'All automated suites passed with 0 open findings.'
                : 'QA attention required: '.$defects->count().' active finding(s). Review Findings below before sign-off.',
            '',
            '## Findings',
        ];

        if ($defects->isEmpty()) {
            $lines[] = 'No failed findings for this run.';
        } else {
            foreach ($defects as $index => $defect) {
                $lines[] = '';
                $lines[] = sprintf('### Finding %d: %s - %s', $index + 1, $defect->code, $defect->title);
                $lines[] = 'KV:Field|Detail';
                $lines[] = '---';
                $lines[] = 'KV:Status|'.$defect->status;
                $lines[] = 'KV:Severity|'.$defect->severity;
                $lines[] = 'KV:Business Rule|'.($defect->business_rule_id ?: 'N/A');
                $lines[] = 'KV:Area / Suite|'.$defect->suite;
                $lines[] = 'KV:URL|'.$defect->url;
                $lines[] = 'KV:HTTP Status|'.($defect->http_status ? 'HTTP '.$defect->http_status : 'UI / Client');
                $lines[] = 'KV:Ownership|'.$defect->ownership;
                $lines[] = 'KV:SLA|'.$defect->slaLabel();
                $lines[] = '### Steps to replicate';

                if ($defect->steps_to_replicate) {
                    foreach (explode("\n", $defect->steps_to_replicate) as $stepLine) {
                        $lines[] = trim($stepLine);
                    }
                } else {
                    $lines[] = '1. Open '.$defect->url.'.';
                    $lines[] = '2. Verify the HTTP status and page behavior.';
                }

                $lines[] = '### Expected';
                $lines[] = $defect->expected;
                $lines[] = '### Actual';
                $lines[] = $defect->actual;

                if ($defect->root_cause) {
                    $lines[] = '### Possible cause';
                    $lines[] = $defect->root_cause;
                }

                if ($defect->recommended_fix) {
                    $lines[] = '### Recommended QA follow-up / fix';
                    $lines[] = $defect->recommended_fix;
                }
            }
        }

        $binary = $pdf->build(
            'Compiled Failed Tests Report - QA',
            'Rules, validations, exceptions, and checkout outcomes',
            $lines
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="failed-tests-latest.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function loginCredentialsPdf(SimplePdfBuilder $pdf): Response
    {
        $sharedPassword = (string) config('desk.password', 'admin');
        if ($sharedPassword === '') {
            $sharedPassword = '(not set — configure ADMIN_PASSWORD)';
        }

        $lines = [
            '## Important',
            'These are local/default desk credentials for the QA Dashboard.',
            'Change ADMIN_PASSWORD and operator passwords before any shared or production host.',
            'Do not commit real passwords. Seed defaults come from DeskOperatorSeeder.',
            '',
            '## How to sign in',
            'KV:Sign-in URL|/login',
            'KV:Registration URL|/register (pending until a QA Lead approves)',
            'KV:Admin URL|/admin/users (QA Lead only)',
            'KV:Seed operators|php artisan db:seed --class=DeskOperatorSeeder',
            '',
            '## Operator accounts (seeded)',
            'TH:Email|Password|Role',
            '---',
            'TR:qa.lead@desk.local|admin|QA Lead (admin panel)',
            'TR:qa.tester@desk.local|admin|QA Engineer',
            'TR:ops@desk.local|admin|Ops Approver',
            '',
            '## Shared desk password',
            'Open /login → "Use shared desk password instead".',
            'KV:Desk password|'.$sharedPassword,
            'KV:Required fields|Your name + Role + Desk password',
            'KV:Config key|ADMIN_PASSWORD (.env) → config desk.password',
            '',
            '## After sign-in',
            'Use Live mode + php artisan qa:worker-check when running real PSLite suites.',
            'Scheduler: php artisan schedule:work or bin/qa-schedule-run.cmd every minute.',
        ];

        $binary = $pdf->build(
            'QA Dashboard Login Credentials',
            'Local operator accounts and shared desk password',
            $lines,
            'PLUMBERSSTOCK · QA DESK · LOCAL ACCESS'
        );

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="qa-dashboard-login-credentials.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deployCheckMarkdown(): Response
    {
        if (! QaTestRun::query()->exists()) {
        }

        $liveRun = QaTestRun::query()->where('environment', 'live')->latest('started_at')->first();
        $lines = [
            '# Deploy Check Summary — PlumbersStock.com',
            '',
            '- **Document ID**: QA-PS-001',
            '- **Environment**: '.strtoupper($liveRun?->environment ?? 'LIVE'),
            '- **Release Gate**: '.($liveRun?->gate ?? 'GO'),
            '- **Pass Rate**: '.number_format((float) ($liveRun?->pass_rate ?? 100), 2).'% ('.($liveRun?->passed_tests ?? 0).'/'.($liveRun?->total_tests ?? 0).')',
            '- **Timestamp**: '.($liveRun?->finished_at?->toIso8601String() ?? now()->toIso8601String()),
            '',
            '## Suites',
        ];

        foreach ($liveRun?->suites_json ?? [] as $suite) {
            $lines[] = sprintf('- **%s**: %d/%d passed (%d failed)', $suite['name'], $suite['passed'], $suite['total'], $suite['failed']);
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="deploy-check-latest.md"',
        ]);
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'environment' => ['required', 'in:'.QaTargetEnvironments::validationIn()],
            'runner_type' => ['required', 'in:deploy_check,playwright_smoke,chunk_check,seo_redirect_check'],
            'cache_mode' => ['required', 'in:normal,no-cache'],
            'cron_expression' => ['required', 'string', 'max:60'],
            'schedule_label' => ['required', 'string', 'max:120'],
        ]);

        $job = QaScheduledJob::query()->create([
            ...$validated,
            'enabled' => true,
            'next_run_at' => now()->addHour(),
        ]);

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'schedule.created',
            "Created scheduled job \"{$job->name}\" ({$job->cron_expression})",
            'QaScheduledJob',
            $job->id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'runner'], false))
            ->with('status', "Scheduled job \"{$job->name}\" added.");
    }

    public function toggleSchedule(QaScheduledJob $schedule): RedirectResponse
    {
        $schedule->enabled = ! $schedule->enabled;
        $schedule->next_run_at = $schedule->enabled ? now()->addHour() : null;
        $schedule->save();

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'schedule.toggled',
            ($schedule->enabled ? 'Enabled' : 'Paused')." scheduled job \"{$schedule->name}\"",
            'QaScheduledJob',
            $schedule->id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'runner'], false))
            ->with('status', "Scheduled job \"{$schedule->name}\" ".($schedule->enabled ? 'enabled' : 'paused').'.');
    }

    public function destroySchedule(QaScheduledJob $schedule): RedirectResponse
    {
        $name = $schedule->name;
        $id = $schedule->id;
        $schedule->delete();

        QaAuditLog::record(
            DeskActor::name(),
            'QA Engineer',
            'schedule.deleted',
            "Removed scheduled job \"{$name}\"",
            'QaScheduledJob',
            $id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'runner'], false))
            ->with('status', "Scheduled job \"{$name}\" removed.");
    }

    public function storeWebhook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:slack,teams,json'],
            'webhook_url' => ['required', 'url', 'max:500'],
        ]);

        $rule = QaWebhookRule::query()->create([
            ...$validated,
            'trigger_no_go' => $request->boolean('trigger_no_go'),
            'trigger_regression' => $request->boolean('trigger_regression'),
            'trigger_pass_rate' => $request->boolean('trigger_pass_rate'),
            'trigger_scheduled_fail' => $request->boolean('trigger_scheduled_fail'),
            'enabled' => true,
            'last_status' => 'Ready',
        ]);

        QaAuditLog::record(
            DeskActor::name(),
            'Ops Approver',
            'webhook.created',
            "Added {$rule->channel} alert rule \"{$rule->name}\"",
            'QaWebhookRule',
            $rule->id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'alerts'], false))
            ->with('status', "Alert webhook \"{$rule->name}\" saved.");
    }

    public function toggleWebhook(QaWebhookRule $webhook): RedirectResponse
    {
        $webhook->enabled = ! $webhook->enabled;
        $webhook->save();

        QaAuditLog::record(
            DeskActor::name(),
            'Ops Approver',
            'webhook.toggled',
            ($webhook->enabled ? 'Enabled' : 'Disabled')." webhook \"{$webhook->name}\"",
            'QaWebhookRule',
            $webhook->id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'alerts'], false))
            ->with('status', "Webhook \"{$webhook->name}\" ".($webhook->enabled ? 'enabled' : 'disabled').'.');
    }

    public function testWebhook(QaWebhookRule $webhook, QaWebhookDispatcher $webhooks): RedirectResponse
    {
        $statusText = $webhooks->deliver($webhook, isTest: true);

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'alerts'], false))
            ->with('status', "Webhook test for \"{$webhook->name}\": {$statusText}");
    }

    public function destroyWebhook(QaWebhookRule $webhook): RedirectResponse
    {
        $name = $webhook->name;
        $id = $webhook->id;
        $webhook->delete();

        QaAuditLog::record(
            DeskActor::name(),
            'Ops Approver',
            'webhook.deleted',
            "Deleted webhook \"{$name}\"",
            'QaWebhookRule',
            $id
        );

        return redirect()
            ->to(route('qa-pilot.index', ['tab' => 'alerts'], false))
            ->with('status', "Webhook \"{$name}\" removed.");
    }

    /**
     * @param  Collection<int, QaDefect>  $defects
     * @return array<string, mixed>
     */
    private function buildRunDiff(?QaTestRun $baseRun, ?QaTestRun $targetRun, $defects): array
    {
        if (! $baseRun || ! $targetRun) {
            return [
                'pass_rate_delta' => 0.0,
                'duration_delta' => 0,
                'suite_rows' => [],
                'regressions' => [],
                'fixed' => [],
                'persistent' => [],
            ];
        }

        $baseSuites = collect($baseRun->suites_json ?? [])->keyBy('name');
        $targetSuites = collect($targetRun->suites_json ?? [])->keyBy('name');
        $allNames = $baseSuites->keys()->merge($targetSuites->keys())->unique()->values();

        $suiteRows = [];
        $regressions = [];
        $fixed = [];
        $persistent = [];

        foreach ($allNames as $name) {
            $b = $baseSuites->get($name, ['passed' => 0, 'failed' => 0, 'total' => 0, 'duration' => 0]);
            $t = $targetSuites->get($name, ['passed' => 0, 'failed' => 0, 'total' => 0, 'duration' => 0]);
            $bFail = (int) ($b['failed'] ?? 0);
            $tFail = (int) ($t['failed'] ?? 0);

            $category = 'unchanged';
            if ($bFail === 0 && $tFail > 0) {
                $category = 'regression';
                $regressions[] = ['suite' => $name, 'base_failed' => $bFail, 'target_failed' => $tFail];
            } elseif ($bFail > 0 && $tFail === 0) {
                $category = 'fixed';
                $fixed[] = ['suite' => $name, 'base_failed' => $bFail, 'target_failed' => $tFail];
            } elseif ($bFail > 0 && $tFail > 0) {
                $category = 'persistent';
                $persistent[] = ['suite' => $name, 'base_failed' => $bFail, 'target_failed' => $tFail];
            }

            $suiteRows[] = [
                'name' => $name,
                'base_passed' => (int) ($b['passed'] ?? 0),
                'base_total' => (int) ($b['total'] ?? 0),
                'base_failed' => $bFail,
                'target_passed' => (int) ($t['passed'] ?? 0),
                'target_total' => (int) ($t['total'] ?? 0),
                'target_failed' => $tFail,
                'delta_failed' => $tFail - $bFail,
                'category' => $category,
            ];
        }

        // Problems first: new regressions, then still-failing, then fixed, then clean.
        $categoryOrder = [
            'regression' => 0,
            'persistent' => 1,
            'fixed' => 2,
            'unchanged' => 3,
        ];

        usort($suiteRows, function (array $left, array $right) use ($categoryOrder): int {
            $byCategory = ($categoryOrder[$left['category']] ?? 99) <=> ($categoryOrder[$right['category']] ?? 99);

            if ($byCategory !== 0) {
                return $byCategory;
            }

            return abs($right['delta_failed']) <=> abs($left['delta_failed']);
        });

        $baselineDefects = $defects
            ->where('status', '!=', 'Verified Closed')
            ->where('cloudflare_flagged', false)
            ->values();

        return [
            'pass_rate_delta' => round((float) $targetRun->pass_rate - (float) $baseRun->pass_rate, 2),
            'duration_delta' => (int) $targetRun->duration_seconds - (int) $baseRun->duration_seconds,
            'suite_rows' => $suiteRows,
            'regressions' => $regressions,
            'fixed' => $fixed,
            'persistent' => $persistent,
            'baseline_defects' => $baselineDefects,
        ];
    }

    /**
     * @param  Collection<int, QaTestRun>  $recentRuns
     * @param  Collection<int, QaDefect>  $defects
     * @return list<array<string, mixed>>
     */
    private function buildFlakeStats($recentRuns, $defects): array
    {
        $suiteRuns = [];

        foreach ($recentRuns as $run) {
            foreach ($run->suites_json ?? [] as $suite) {
                $name = (string) ($suite['name'] ?? '');
                if ($name === '') {
                    continue;
                }
                $suiteRuns[$name]['runs'] = ($suiteRuns[$name]['runs'] ?? 0) + 1;
                $suiteRuns[$name]['failures'] = ($suiteRuns[$name]['failures'] ?? 0) + (((int) ($suite['failed'] ?? 0)) > 0 ? 1 : 0);
            }
        }

        $rows = [];
        foreach ($suiteRuns as $name => $stat) {
            $runsCount = max(1, $stat['runs']);
            $failures = $stat['failures'];
            $isFlaky = $failures > 0 && $failures < $runsCount;
            $rate = round(($failures / $runsCount) * 100, 1);

            $rows[] = [
                'suite' => $name,
                'runs' => $runsCount,
                'failures' => $failures,
                'flake_rate' => $rate,
                'classification' => $failures === 0 ? 'Stable' : ($isFlaky ? 'Intermittent / Flaky' : 'Consistent Failure'),
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['flake_rate'] <=> $a['flake_rate']);

        return $rows;
    }
}
