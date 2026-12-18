<?php

namespace App\Services;

use App\Models\QaAuditLog;
use App\Models\QaTestRun;
use App\Support\DeskActor;
use App\Support\QaExecutionMode;
use App\Support\QaTargetEnvironments;
use Closure;
use Illuminate\Support\Carbon;

class QaSuiteRunner
{
    private ?string $triageNotice = null;

    /**
     * @var array{created: int, reopened: int, linked: int, closed: int}
     */
    private array $lastTriageSummary = [
        'created' => 0,
        'reopened' => 0,
        'linked' => 0,
        'closed' => 0,
    ];

    public function __construct(
        private QaDefectTriageLogger $triageLogger,
        private QaLiveSuiteWorker $liveWorker,
    ) {}

    /**
     * Execute either the in-desk simulation catalog or the live HTTP suite worker.
     *
     * @return array<string, mixed>
     */
    public function run(
        string $environment,
        string $runner,
        string $cacheMode = 'normal',
        ?Closure $onLog = null,
        bool $pause = true,
    ): array {
        if (QaExecutionMode::isLive()) {
            return $this->liveWorker->run($environment, $runner, $cacheMode, $onLog);
        }

        return $this->simulate($environment, $runner, $cacheMode, $onLog, $pause);
    }

    /**
     * @return array{created: int, reopened: int, linked: int, closed: int}
     */
    public function lastTriageSummary(): array
    {
        return $this->lastTriageSummary;
    }

    public function lastTriageNotice(): ?string
    {
        return $this->triageNotice;
    }

    /**
     * @return array{
     *     environment: string,
     *     runner_type: string,
     *     cache_mode: string,
     *     command: string,
     *     status: string,
     *     gate: string,
     *     total_tests: int,
     *     passed_tests: int,
     *     failed_tests: int,
     *     pass_rate: float,
     *     flake_rate: float,
     *     duration_seconds: int,
     *     critical_count: int,
     *     major_count: int,
     *     minor_count: int,
     *     cloudflare_challenged: bool,
     *     suites_json: list<array<string, mixed>>,
     *     log_output: string,
     *     log_lines: list<string>,
     *     started_at: Carbon,
     *     finished_at: Carbon,
     *     simulation: bool,
     *     detected_issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>
     * }
     */
    public function simulate(
        string $environment,
        string $runner,
        string $cacheMode = 'normal',
        ?Closure $onLog = null,
        bool $pause = true,
    ): array {
        $environment = QaTargetEnvironments::normalize($environment);

        $commands = [
            'deploy_check' => 'pnpm run test:deploy',
            'playwright_smoke' => 'pnpm run test:e2e:live',
            'chunk_check' => 'pnpm exec tsx scripts/check-chunk-integrity.ts --no-cache',
            'seo_redirect_check' => 'pnpm exec tsx scripts/check-seo-redirects.ts',
            'compile_pdf' => 'pnpm exec tsx scripts/compile-failed-tests-pdf.ts',
        ];

        if (! array_key_exists($runner, $commands)) {
            $runner = 'deploy_check';
        }

        $cacheMode = $cacheMode === 'no-cache' ? 'no-cache' : 'normal';
        $command = $commands[$runner];

        if ($cacheMode === 'no-cache' && ! str_contains($command, '--no-cache')) {
            $command .= ' --no-cache';
        }

        $targetUrl = QaTargetEnvironments::url($environment);

        $startedAt = now();
        $logLines = [];
        $emit = function (string $line) use (&$logLines, $onLog): void {
            $logLines[] = $line;
            if ($onLog !== null) {
                $onLog($line);
            }
        };

        $pauseMicros = ($pause && ! app()->runningUnitTests()) ? 80000 : 0;
        $sleep = function (int $micros) use ($pauseMicros): void {
            $wait = $micros > 0 ? min($micros, max($pauseMicros, 0)) : 0;
            if ($wait > 0) {
                usleep($wait);
            }
        };

        $emit('['.now()->format('H:i:s').'] [simulation] Starting '.$command);
        $emit('['.now()->format('H:i:s')."] Environment: {$environment} ({$targetUrl})");
        $emit('['.now()->format('H:i:s').'] Mode: in-desk simulation catalog (QA_SIMULATION_MODE=true)');

        $suites = [];
        $total = 0;
        $passed = 0;
        $failed = 0;
        $critical = 0;
        $major = 0;
        $minor = 0;
        $cfChallenged = false;
        $detectedIssues = [];

        if ($runner === 'deploy_check') {
            $plan = QaDeployCheckPlan::planFor($environment);
            $suiteCount = count($plan);

            foreach ($plan as $index => $suite) {
                $sleep($pauseMicros);

                $suitePassed = $suite['total'] - $suite['failed'];
                $total += $suite['total'];
                $passed += $suitePassed;
                $failed += $suite['failed'];

                foreach ($suite['failures'] as $failure) {
                    if ($failure['severity'] === 'major') {
                        $major++;
                    } elseif ($failure['severity'] === 'critical') {
                        $critical++;
                    } else {
                        $minor++;
                    }

                    $detectedIssues[$failure['code']] = [
                        'code' => $failure['code'],
                        'suite' => $suite['name'],
                        'severity' => $failure['severity'],
                        'case' => $failure['case'],
                        'cloudflare_flagged' => false,
                    ];
                }

                $hasMajor = collect($suite['failures'])->contains(
                    fn (array $failure): bool => $failure['severity'] === 'major'
                );

                $suites[] = [
                    'name' => $suite['name'],
                    'total' => $suite['total'],
                    'passed' => $suitePassed,
                    'failed' => $suite['failed'],
                    'duration' => 12 + ($index * 3),
                    'status' => $suite['failed'] === 0 ? 'passed' : ($hasMajor ? 'major' : 'minor'),
                ];

                $statusText = $suite['failed'] === 0 ? 'PASS' : "{$suite['failed']} FAIL";
                $emit(sprintf(
                    '[suite %d/%d] %-14s %d/%d %s',
                    $index + 1,
                    $suiteCount,
                    $suite['name'],
                    $suitePassed,
                    $suite['total'],
                    $statusText
                ));

                foreach (array_slice($suite['cases'], 0, 2) as $case) {
                    $emit("[case] {$suite['name']} · {$case} [PASS]");
                }

                foreach ($suite['edge_cases'] as $edgeCase) {
                    $emit("[edge-case] {$suite['name']} · {$edgeCase} [PASS]");
                }

                foreach ($suite['failures'] as $failure) {
                    $emit(sprintf(
                        '[fail] %s · %s (%s: %s)',
                        $suite['name'],
                        $failure['case'],
                        strtoupper($failure['severity']),
                        $failure['code']
                    ));
                }
            }

            if (QaTargetEnvironments::isLiveLike($environment)) {
                $cfChallenged = true;
                $emit('[edge] Cloudflare Turnstile HTTP 403 (cf-mitigated: challenge) observed -> Flagged as Manual Browser Verification Required.');
            }

            if ($cacheMode === 'no-cache') {
                $emit('[edge-case] Deploy check re-ran with Cache-Control: no-cache to catch stale chunk references.');
            }
        } elseif ($runner === 'playwright_smoke') {
            $sleep(150000);
            $total = 48;
            $passed = 48;
            $suites = [
                ['name' => 'Site Pages Smoke', 'total' => 24, 'passed' => 24, 'failed' => 0, 'duration' => 28, 'status' => 'passed'],
                ['name' => 'Header/Nav/Footer Crawl', 'total' => 24, 'passed' => 24, 'failed' => 0, 'duration' => 31, 'status' => 'passed'],
            ];
            $emit('[playwright] e2e/smoke/site-pages.spec.ts -> 24/24 PASS (0 ChunkLoadError, 0 soft-404)');
            $sleep(150000);
            $emit('[playwright] e2e/smoke/site-links.spec.ts -> 24/24 PASS');
            if (QaTargetEnvironments::isLiveLike($environment)) {
                $cfChallenged = true;
                $emit('[edge] Turnstile challenge noticed on headless checkout probe (manual browser verification advised).');
            }
        } elseif ($runner === 'chunk_check') {
            $sleep(150000);
            $total = 16;
            $passed = 16;
            $suites = [
                ['name' => 'No-Cache HTML & JS Chunks', 'total' => 16, 'passed' => 16, 'failed' => 0, 'duration' => 9, 'status' => 'passed'],
            ];
            $emit('[chunk-check] Fetching fresh HTML with Cache-Control: no-cache...');
            $sleep(150000);
            $emit('[chunk-check] Verified 16/16 /_next/static/chunks/*.js assets returned HTTP 200 (0 stale chunks).');
        } elseif ($runner === 'seo_redirect_check') {
            $emit('[seo] Checking legacy redirects (/cart, /checkout) and retired category HTTP 410...');
            $sleep(150000);
            $total = 18;
            $passed = QaTargetEnvironments::isLiveLike($environment) ? 17 : 18;
            $failed = $total - $passed;
            $major = $failed;
            $suites = [
                ['name' => 'SEO & Legacy Redirects', 'total' => $total, 'passed' => $passed, 'failed' => $failed, 'duration' => 9, 'status' => $failed > 0 ? 'major' : 'passed'],
            ];
            $emit('[seo] /cart -> 301 /cart-v2 [PASS]');
            $emit('[seo] /retired-category -> HTTP 410 Gone [PASS]');
            if ($failed > 0) {
                $emit('[seo] /checkout -> HTTP 404 (expected 301 -> /checkout-v2) [MAJOR]');
                $detectedIssues['LIVE-CO002 / NL012'] = [
                    'code' => 'LIVE-CO002 / NL012',
                    'suite' => 'SEO & Legacy Redirects',
                    'severity' => 'major',
                    'case' => 'Legacy /checkout returns 404 instead of redirecting to /checkout-v2',
                    'cloudflare_flagged' => false,
                ];
            } else {
                $emit('[seo] /checkout -> 301 /checkout-v2 [PASS]');
            }
        } else {
            $sleep(150000);
            $total = 1;
            $passed = 1;
            $suites = [
                ['name' => 'Failed Tests PDF Compiler', 'total' => 1, 'passed' => 1, 'failed' => 0, 'duration' => 4, 'status' => 'passed'],
            ];
            $emit('[pdf] Reading latest failed findings from SQLite...');
            $sleep(150000);
            $emit('[pdf] Compiled test-results/failed-tests/failed-tests-latest.pdf successfully.');
        }

        if ($cfChallenged) {
            $detectedIssues['LIVE-CF403'] = [
                'code' => 'LIVE-CF403',
                'suite' => 'Checkout',
                'severity' => 'minor',
                'case' => 'Cloudflare Turnstile HTTP 403 (cf-mitigated: challenge) on headless probe',
                'cloudflare_flagged' => true,
            ];
        }

        $passRate = $total > 0 ? round(($passed / $total) * 100, 2) : 100.00;
        $gate = QaTestRun::computeGate($critical, $major);
        $status = $gate === 'NO-GO' ? 'failed' : ($gate === 'CONDITIONAL' ? 'conditional' : 'passed');
        $finishedAt = now();

        $emit("[gate] Pass rate: {$passRate}% | Critical: {$critical}, Major: {$major}, Minor: {$minor} | Gate: {$gate}");

        return [
            'environment' => $environment,
            'runner_type' => $runner,
            'cache_mode' => $cacheMode,
            'command' => $command,
            'status' => $status,
            'gate' => $gate,
            'total_tests' => $total,
            'passed_tests' => $passed,
            'failed_tests' => $failed,
            'pass_rate' => $passRate,
            'flake_rate' => QaTargetEnvironments::isLiveLike($environment) ? 0.5 : 0.0,
            'duration_seconds' => max(4, (int) $finishedAt->diffInSeconds($startedAt) + 12),
            'critical_count' => $critical,
            'major_count' => $major,
            'minor_count' => $minor,
            'cloudflare_challenged' => $cfChallenged,
            'suites_json' => $suites,
            'log_output' => implode("\n", $logLines),
            'log_lines' => $logLines,
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'simulation' => true,
            'detected_issues' => array_values($detectedIssues),
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function persist(array $result, bool $scheduled = false): QaTestRun
    {
        $run = QaTestRun::query()->create([
            'environment' => $result['environment'],
            'runner_type' => $result['runner_type'],
            'cache_mode' => $result['cache_mode'],
            'command' => $result['command'],
            'status' => $result['status'],
            'gate' => $result['gate'],
            'total_tests' => $result['total_tests'],
            'passed_tests' => $result['passed_tests'],
            'failed_tests' => $result['failed_tests'],
            'pass_rate' => $result['pass_rate'],
            'flake_rate' => $result['flake_rate'],
            'duration_seconds' => $result['duration_seconds'],
            'critical_count' => $result['critical_count'],
            'major_count' => $result['major_count'],
            'minor_count' => $result['minor_count'],
            'cloudflare_challenged' => $result['cloudflare_challenged'],
            'suites_json' => $result['suites_json'],
            'log_output' => $result['log_output'],
            'started_at' => $result['started_at'],
            'finished_at' => $result['finished_at'],
        ]);

        QaAuditLog::record(
            $scheduled ? 'Scheduler' : DeskActor::name(),
            $scheduled ? 'System' : DeskActor::role(),
            $scheduled ? 'run.scheduled_completed' : 'run.completed',
            sprintf(
                'Executed %s on %s (%s): %d/%d passed (%.2f%%, %s)%s',
                $result['runner_type'],
                strtoupper($result['environment']),
                $result['cache_mode'],
                $result['passed_tests'],
                $result['total_tests'],
                $result['pass_rate'],
                $result['gate'],
                $result['simulation'] ? ' [simulation]' : ''
            ),
            'QaTestRun',
            $run->id,
            $result['command']
        );

        $issues = $result['detected_issues'] ?? [];
        $this->lastTriageSummary = $this->triageLogger->log(
            $run,
            is_array($issues) ? $issues : [],
            $scheduled
        );
        $this->triageNotice = $this->noticeFor($this->lastTriageSummary);

        if ($this->triageNotice !== null) {
            $run->log_output = trim((string) $run->log_output."\n".$this->triageNotice);
            $run->save();
        }

        return $run;
    }

    /**
     * @param  array{created: int, reopened: int, linked: int, closed?: int}  $summary
     */
    private function noticeFor(array $summary): ?string
    {
        $created = $summary['created'];
        $reopened = $summary['reopened'];
        $linked = $summary['linked'];
        $closed = $summary['closed'] ?? 0;
        $stamp = '['.now()->format('H:i:s').'] ';

        if ($created > 0 && $reopened > 0) {
            $message = "Logged {$created} detected issue(s) and reopened {$reopened} in Defect Triage.";
        } elseif ($created > 0) {
            $message = "Logged {$created} detected issue(s) to Defect Triage.";
        } elseif ($reopened > 0) {
            $message = "Reopened {$reopened} detected issue(s) in Defect Triage.";
        } elseif ($linked > 0) {
            $message = "{$linked} detected issue(s) already open in Defect Triage.";
        } elseif ($closed > 0) {
            $message = "Auto-closed {$closed} resolved issue(s) in Defect Triage.";
        } else {
            return null;
        }

        if ($closed > 0 && ! str_starts_with($message, 'Auto-closed')) {
            $message = rtrim($message, '.')."; auto-closed {$closed} resolved issue(s).";
        }

        return $stamp.'[triage] '.$message;
    }
}
