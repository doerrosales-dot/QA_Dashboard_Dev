<?php

namespace App\Services;

use App\Models\QaTestRun;
use App\Support\QaTargetEnvironments;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Throwable;

class QaLiveSuiteWorker
{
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
    public function run(
        string $environment,
        string $runner,
        string $cacheMode = 'normal',
        ?Closure $onLog = null,
    ): array {
        $environment = QaTargetEnvironments::normalize($environment);

        if (! in_array($runner, ['deploy_check', 'playwright_smoke', 'chunk_check', 'seo_redirect_check', 'compile_pdf'], true)) {
            $runner = 'deploy_check';
        }

        $cacheMode = $cacheMode === 'no-cache' ? 'no-cache' : 'normal';
        $targetUrl = QaTargetEnvironments::url($environment);
        $startedAt = now();
        $logLines = [];
        $emit = function (string $line) use (&$logLines, $onLog): void {
            $logLines[] = $line;
            if ($onLog !== null) {
                $onLog($line);
            }
        };

        $cwd = $this->workerCwd();

        if ($cwd !== null) {
            $emit('['.now()->format('H:i:s')."] [live] PSLite worker cwd={$cwd}");
            $processResult = $this->runPnpmSuite($cwd, $environment, $runner, $cacheMode, $targetUrl, $emit, $startedAt, $logLines);

            if ($processResult !== null) {
                return $processResult;
            }

            $emit('['.now()->format('H:i:s').'] [live] pnpm suite did not produce a usable summary; falling back to HTTP probes.');
        } else {
            $emit('['.now()->format('H:i:s').'] [live] QA_WORKER_CWD is not set; using HTTP probes only.');
        }

        return $this->runHttpProbes($environment, $runner, $cacheMode, $targetUrl, $emit, $startedAt, $logLines);
    }

    public function workerCwd(): ?string
    {
        $cwd = config('qa.worker.cwd');

        if (! is_string($cwd) || $cwd === '' || ! is_dir($cwd)) {
            return null;
        }

        if (! is_file($cwd.DIRECTORY_SEPARATOR.'package.json')) {
            return null;
        }

        return $cwd;
    }

    /**
     * Absolute node.exe when configured/found; otherwise a bare "node" name for PATH lookup.
     */
    public function resolveNodeBinary(): ?string
    {
        $configured = config('qa.worker.node_bin');
        if (is_string($configured) && $configured !== '') {
            if (is_file($configured)) {
                return $configured;
            }
            if (is_dir($configured)) {
                foreach (['node.exe', 'node'] as $name) {
                    $candidate = $configured.DIRECTORY_SEPARATOR.$name;
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        foreach ($this->pathPrependDirectories() as $dir) {
            foreach (['node.exe', 'node'] as $name) {
                $candidate = $dir.DIRECTORY_SEPARATOR.$name;
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return 'node';
    }

    /**
     * Absolute pnpm launcher when found beside Node; otherwise "pnpm".
     */
    public function resolvePnpmBinary(): ?string
    {
        foreach ($this->pathPrependDirectories() as $dir) {
            foreach (['pnpm.CMD', 'pnpm.cmd', 'pnpm'] as $name) {
                $candidate = $dir.DIRECTORY_SEPARATOR.$name;
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        $node = $this->resolveNodeBinary();
        if (is_string($node) && is_file($node)) {
            $dir = dirname($node);
            foreach (['pnpm.CMD', 'pnpm.cmd', 'pnpm'] as $name) {
                $candidate = $dir.DIRECTORY_SEPARATOR.$name;
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return 'pnpm';
    }

    /**
     * @param  Closure(string): void  $emit
     * @param  list<string>  $logLines
     * @return array<string, mixed>|null
     */
    private function runPnpmSuite(
        string $cwd,
        string $environment,
        string $runner,
        string $cacheMode,
        string $targetUrl,
        Closure $emit,
        Carbon $startedAt,
        array &$logLines,
    ): ?array {
        $command = $this->pnpmCommand($runner, $environment, $targetUrl);

        if ($command === null) {
            return null;
        }

        $display = implode(' ', $command);
        $emit('['.now()->format('H:i:s')."] [live] Starting {$display}");
        $emit('['.now()->format('H:i:s')."] Environment: {$environment} ({$targetUrl})");
        $emit('['.now()->format('H:i:s').'] Mode: live suite worker (pnpm / PSLite)');

        $processEnv = $this->pnpmProcessEnv($environment, $cacheMode, $targetUrl, $emit);

        try {
            $pending = Process::path($cwd)
                ->timeout((int) config('qa.worker.process_timeout', 1800))
                ->env($processEnv)
                ->start($command, function (string $type, string $output) use ($emit): void {
                    foreach (preg_split("/\r\n|\n|\r/", $output) ?: [] as $line) {
                        if (is_string($line) && trim($line) !== '') {
                            $emit('[pnpm] '.$line);
                        }
                    }
                });

            // Poll instead of a single wait() so quiet suites (Checkout) still emit
            // heartbeats and keep the SSE proxy from idle-closing the stream.
            $lastHeartbeatAt = time();
            while ($pending->running()) {
                usleep(500_000);

                if ((time() - $lastHeartbeatAt) >= 15) {
                    $emit('['.now()->format('H:i:s').'] [live] … still running (waiting on pnpm suite output)');
                    $lastHeartbeatAt = time();
                }
            }

            $result = $pending->wait();
        } catch (Throwable $exception) {
            $emit('['.now()->format('H:i:s').'] [live] pnpm worker failed to start: '.$exception->getMessage());

            return null;
        }

        $combinedOutput = $result->output()."\n".$result->errorOutput();
        $emit('['.now()->format('H:i:s').'] [live] Process exit code '.$result->exitCode().($result->successful() ? ' [PASS]' : ' [FAIL]'));

        if ($this->looksLikeMissingNode($combinedOutput)) {
            $emit('['.now()->format('H:i:s').'] [live] Node.js is not on PATH for the PHP worker. Set QA_WORKER_NODE_BIN / QA_WORKER_PATH_PREPEND, then retry.');

            return null;
        }

        $parsed = $this->parsePnpmResults($cwd, $runner, $combinedOutput, $result->successful(), $startedAt);

        if ($parsed === null) {
            return null;
        }

        return $this->finalizeResult(
            $environment,
            $runner,
            $cacheMode,
            $display,
            $parsed,
            $startedAt,
            $emit,
            $logLines,
        );
    }

    /**
     * @return list<string>|null
     */
    private function pnpmCommand(string $runner, string $environment, string $targetUrl): ?array
    {
        // Always pass an explicit base URL so PSLite never inherits a hostname-only default
        // (and so internal live IPs like http://192.168.2.176 work).
        $baseUrlArg = '--base-url='.$targetUrl;

        $envFlag = match (true) {
            $environment === 'local' => '--local',
            $environment === 'dev' => '--dev',
            default => '--live',
        };

        $pnpm = $this->resolvePnpmBinary() ?? 'pnpm';

        return match ($runner) {
            'deploy_check' => [$pnpm, 'exec', 'tsx', 'scripts/qa-deploy-check.ts', $baseUrlArg],
            'playwright_smoke' => [$pnpm, 'exec', 'tsx', 'scripts/run-e2e.ts', $envFlag, $baseUrlArg],
            'seo_redirect_check' => [
                $pnpm, 'exec', 'tsx', 'scripts/generate-test-results-pdf.ts',
                'tests/seo/seoValidationScenarios.test.ts',
                $baseUrlArg,
            ],
            'compile_pdf' => [$pnpm, 'exec', 'tsx', 'scripts/compile-failed-tests-pdf.ts'],
            // No dedicated PSLite chunk script in this checkout — HTTP probes handle it.
            'chunk_check' => null,
            default => null,
        };
    }

    /**
     * @return array{
     *     suites: list<array<string, mixed>>,
     *     total: int,
     *     passed: int,
     *     failed: int,
     *     critical: int,
     *     major: int,
     *     minor: int,
     *     cloudflare_challenged: bool,
     *     detected_issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>
     * }|null
     */
    private function parsePnpmResults(
        string $cwd,
        string $runner,
        string $output,
        bool $successful,
        ?Carbon $startedAt = null,
    ): ?array {
        if ($runner === 'deploy_check') {
            $fromMarkdown = $this->parseDeployCheckMarkdown($cwd, $startedAt);
            if ($fromMarkdown !== null) {
                return $fromMarkdown;
            }
        }

        if ($runner === 'compile_pdf') {
            return [
                'suites' => [[
                    'name' => 'Failed Tests PDF Compiler',
                    'total' => 1,
                    'passed' => $successful ? 1 : 0,
                    'failed' => $successful ? 0 : 1,
                    'duration' => 1,
                    'status' => $successful ? 'passed' : 'major',
                ]],
                'total' => 1,
                'passed' => $successful ? 1 : 0,
                'failed' => $successful ? 0 : 1,
                'critical' => 0,
                'major' => $successful ? 0 : 1,
                'minor' => 0,
                'cloudflare_challenged' => str_contains(strtolower($output), 'cloudflare'),
                'detected_issues' => $successful ? [] : [[
                    'code' => 'PDF-COMPILE',
                    'suite' => 'Failed Tests PDF Compiler',
                    'severity' => 'major',
                    'case' => 'compile-failed-tests-pdf.ts exited non-zero',
                    'cloudflare_flagged' => false,
                ]],
            ];
        }

        $fromOutput = $this->parseCountsFromOutput($output, $runner, $successful);

        return $fromOutput;
    }

    /**
     * @return array{
     *     suites: list<array<string, mixed>>,
     *     total: int,
     *     passed: int,
     *     failed: int,
     *     critical: int,
     *     major: int,
     *     minor: int,
     *     cloudflare_challenged: bool,
     *     detected_issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>
     * }|null
     */
    private function parseDeployCheckMarkdown(string $cwd, ?Carbon $startedAt = null): ?array
    {
        $path = $cwd.DIRECTORY_SEPARATOR.'test-results'.DIRECTORY_SEPARATOR.'deploy-check'.DIRECTORY_SEPARATOR.'deploy-check-latest.md';

        if (! is_file($path)) {
            return null;
        }

        // Never reuse a prior deploy-check report when pnpm failed before rewriting it
        // (classic symptom: "'node' is not recognized" + yesterday's 99.16% CONDITIONAL).
        if ($startedAt !== null) {
            $mtime = filemtime($path);
            if ($mtime === false || $mtime < ($startedAt->getTimestamp() - 5)) {
                return null;
            }
        }

        $markdown = (string) file_get_contents($path);
        $suites = [];
        $detectedIssues = [];
        $total = 0;
        $passed = 0;
        $failed = 0;
        $major = 0;
        $critical = 0;
        $minor = 0;

        foreach (preg_split("/\r\n|\n|\r/", $markdown) ?: [] as $line) {
            if (! is_string($line) || ! preg_match('/^\|\s*([^|]+?)\s*\|\s*\*\*(Passed|Failed)\*\*\s*\|\s*([^|]+?)\s*\|\s*([^|]+?)\s*\|/', $line, $match)) {
                continue;
            }

            $name = trim($match[1]);
            if (in_array($name, ['Suite', '---'], true) || str_starts_with($name, '---')) {
                continue;
            }

            $verdict = $match[2];
            $suitePassed = is_numeric(trim($match[3])) ? (int) trim($match[3]) : 0;
            $suiteFailed = is_numeric(trim($match[4])) ? (int) trim($match[4]) : ($verdict === 'Failed' ? 1 : 0);
            $suiteTotal = max(1, $suitePassed + $suiteFailed);

            $total += $suiteTotal;
            $passed += $suitePassed;
            $failed += $suiteFailed;

            if ($verdict === 'Failed') {
                $severity = $suitePassed === 0 ? 'critical' : 'major';
                if ($severity === 'critical') {
                    $critical++;
                } else {
                    $major++;
                }

                $code = strtoupper(str_replace(' ', '-', $name)).'-FAIL';
                $detectedIssues[] = [
                    'code' => $code,
                    'suite' => $name,
                    'severity' => $severity,
                    'case' => "{$name} suite failed in pnpm test:deploy (see suite PDF under test-results/)",
                    'cloudflare_flagged' => false,
                ];
            }

            $suites[] = [
                'name' => $name,
                'total' => $suiteTotal,
                'passed' => $suitePassed,
                'failed' => $suiteFailed,
                'duration' => 1,
                'status' => $verdict === 'Passed' ? 'passed' : ($suitePassed === 0 ? 'major' : 'major'),
            ];
        }

        if ($suites === []) {
            return null;
        }

        return [
            'suites' => $suites,
            'total' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'critical' => $critical,
            'major' => $major,
            'minor' => $minor,
            'cloudflare_challenged' => false,
            'detected_issues' => $detectedIssues,
        ];
    }

    /**
     * @return array{
     *     suites: list<array<string, mixed>>,
     *     total: int,
     *     passed: int,
     *     failed: int,
     *     critical: int,
     *     major: int,
     *     minor: int,
     *     cloudflare_challenged: bool,
     *     detected_issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>
     * }
     */
    private function parseCountsFromOutput(string $output, string $runner, bool $successful): array
    {
        $passed = 0;
        $failed = 0;
        $cloudflare = str_contains(strtolower($output), 'cloudflare');

        if (preg_match_all('/Passed:\s*(\d+)\s*[·.]\s*Failed:\s*(\d+)/', $output, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $passed += (int) $match[1];
                $failed += (int) $match[2];
            }
        } elseif (preg_match('/(\d+)\s+passed.*?(\d+)\s+failed/i', $output, $match)) {
            $passed = (int) $match[1];
            $failed = (int) $match[2];
        } elseif (preg_match('/(\d+)\s+passed/i', $output, $match)) {
            $passed = (int) $match[1];
            $failed = $successful ? 0 : 1;
        } else {
            $passed = $successful ? 1 : 0;
            $failed = $successful ? 0 : 1;
        }

        $total = max(1, $passed + $failed);
        $name = match ($runner) {
            'playwright_smoke' => 'Playwright Live Smoke',
            'seo_redirect_check' => 'SEO Validation',
            default => 'Live Suite',
        };

        $issues = [];
        $major = 0;
        $critical = 0;

        if ($failed > 0) {
            $severity = $passed === 0 ? 'critical' : 'major';
            if ($severity === 'critical') {
                $critical = 1;
            } else {
                $major = 1;
            }
            $issues[] = [
                'code' => strtoupper($runner).'-FAIL',
                'suite' => $name,
                'severity' => $severity,
                'case' => "{$name} reported {$failed} failed case(s)",
                'cloudflare_flagged' => $cloudflare,
            ];
        }

        return [
            'suites' => [[
                'name' => $name,
                'total' => $total,
                'passed' => $passed,
                'failed' => $failed,
                'duration' => 1,
                'status' => $failed === 0 ? 'passed' : 'major',
            ]],
            'total' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'critical' => $critical,
            'major' => $major,
            'minor' => $cloudflare ? 1 : 0,
            'cloudflare_challenged' => $cloudflare,
            'detected_issues' => $issues,
        ];
    }

    /**
     * @param  array{
     *     suites: list<array<string, mixed>>,
     *     total: int,
     *     passed: int,
     *     failed: int,
     *     critical: int,
     *     major: int,
     *     minor: int,
     *     cloudflare_challenged: bool,
     *     detected_issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>
     * }  $parsed
     * @param  Closure(string): void  $emit
     * @param  list<string>  $logLines
     * @return array<string, mixed>
     */
    private function finalizeResult(
        string $environment,
        string $runner,
        string $cacheMode,
        string $command,
        array $parsed,
        Carbon $startedAt,
        Closure $emit,
        array &$logLines,
    ): array {
        $passRate = $parsed['total'] > 0
            ? round(($parsed['passed'] / $parsed['total']) * 100, 2)
            : 100.00;
        $gate = QaTestRun::computeGate($parsed['critical'], $parsed['major']);
        $status = $gate === 'NO-GO' ? 'failed' : ($gate === 'CONDITIONAL' ? 'conditional' : 'passed');
        $finishedAt = now();

        $emit("[gate] Pass rate: {$passRate}% | Critical: {$parsed['critical']}, Major: {$parsed['major']}, Minor: {$parsed['minor']} | Gate: {$gate}");

        return [
            'environment' => $environment,
            'runner_type' => $runner,
            'cache_mode' => $cacheMode,
            'command' => $command,
            'status' => $status,
            'gate' => $gate,
            'total_tests' => $parsed['total'],
            'passed_tests' => $parsed['passed'],
            'failed_tests' => $parsed['failed'],
            'pass_rate' => $passRate,
            'flake_rate' => 0.0,
            'duration_seconds' => max(1, (int) $finishedAt->diffInSeconds($startedAt)),
            'critical_count' => $parsed['critical'],
            'major_count' => $parsed['major'],
            'minor_count' => $parsed['minor'],
            'cloudflare_challenged' => $parsed['cloudflare_challenged'],
            'suites_json' => $parsed['suites'],
            'log_output' => implode("\n", $logLines),
            'log_lines' => $logLines,
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'simulation' => false,
            'detected_issues' => $parsed['detected_issues'],
        ];
    }

    /**
     * @param  Closure(string): void  $emit
     * @param  list<string>  $logLines
     * @return array<string, mixed>
     */
    private function runHttpProbes(
        string $environment,
        string $runner,
        string $cacheMode,
        string $targetUrl,
        Closure $emit,
        Carbon $startedAt,
        array &$logLines,
    ): array {
        $commands = [
            'deploy_check' => 'live-http:deploy-check',
            'playwright_smoke' => 'live-http:smoke-crawl',
            'chunk_check' => 'live-http:chunk-integrity',
            'seo_redirect_check' => 'live-http:seo-redirects',
            'compile_pdf' => 'live-http:compile-pdf-notice',
        ];
        $command = $commands[$runner];

        $emit('['.now()->format('H:i:s').'] [live] Starting '.$command);
        $emit('['.now()->format('H:i:s')."] Environment: {$environment} ({$targetUrl})");
        $emit('['.now()->format('H:i:s').'] Mode: live suite worker (HTTP probes)');

        if ($this->shouldRelaxSsl($targetUrl)) {
            $emit('['.now()->format('H:i:s').'] [live] TLS verify relaxed for IP/internal target (Http::withoutVerifying).');
        }

        $suites = [];
        $detectedIssues = [];
        $total = 0;
        $passed = 0;
        $failed = 0;
        $critical = 0;
        $major = 0;
        $minor = 0;
        $cfChallenged = false;

        if ($runner === 'compile_pdf') {
            $emit('[live] PDF compile needs QA_WORKER_CWD pointing at PSLite (scripts/compile-failed-tests-pdf.ts).');
            $parsed = [
                'suites' => [[
                    'name' => 'Failed Tests PDF Compiler',
                    'total' => 1,
                    'passed' => 0,
                    'failed' => 1,
                    'duration' => 1,
                    'status' => 'major',
                ]],
                'total' => 1,
                'passed' => 0,
                'failed' => 1,
                'critical' => 0,
                'major' => 1,
                'minor' => 0,
                'cloudflare_challenged' => false,
                'detected_issues' => [[
                    'code' => 'PDF-NO-CWD',
                    'suite' => 'Failed Tests PDF Compiler',
                    'severity' => 'major',
                    'case' => 'Set QA_WORKER_CWD to the PSLite checkout to compile failed-test PDFs',
                    'cloudflare_flagged' => false,
                ]],
            ];

            return $this->finalizeResult($environment, $runner, $cacheMode, $command, $parsed, $startedAt, $emit, $logLines);
        }

        $probePlan = $this->probePlan($runner);
        $suiteCount = count($probePlan);

        foreach ($probePlan as $index => $suite) {
            $suitePassed = 0;
            $suiteFailed = 0;
            $suiteFailures = [];
            $suiteStarted = microtime(true);

            $emit(sprintf('[suite %d/%d] %s', $index + 1, $suiteCount, $suite['name']));

            foreach ($suite['probes'] as $probe) {
                $path = $probe['path'];
                $url = $targetUrl.$path;
                $headers = $cacheMode === 'no-cache'
                    ? ['Cache-Control' => 'no-cache', 'Pragma' => 'no-cache']
                    : [];

                try {
                    $response = $this->liveHttp($targetUrl)
                        ->withHeaders($headers)
                        ->withOptions(['allow_redirects' => $probe['follow_redirects'] ?? true])
                        ->get($url);

                    $statusCode = $response->status();
                    $ok = $this->statusIsAcceptable($statusCode, $probe['expect'] ?? 'success');
                    $cf = $this->looksLikeCloudflareChallenge($response);

                    if ($cf) {
                        $cfChallenged = true;
                        $emit("[edge] Cloudflare challenge on {$path} (HTTP {$statusCode}) — flagged for manual browser verification.");
                    }

                    if ($ok) {
                        $suitePassed++;
                        $emit("[probe] {$suite['name']} · {$path} -> HTTP {$statusCode} [PASS]");
                    } else {
                        $suiteFailed++;
                        $severity = $probe['severity'] ?? 'major';
                        $code = $probe['code'] ?? strtoupper($suite['name']).'-HTTP'.$statusCode;
                        $suiteFailures[] = [
                            'case' => $probe['case'] ?? "Probe {$path}",
                            'severity' => $severity,
                            'code' => $code,
                        ];
                        $emit("[fail] {$suite['name']} · {$path} -> HTTP {$statusCode} [".strtoupper($severity).": {$code}]");
                        $detectedIssues[$code] = [
                            'code' => $code,
                            'suite' => $suite['name'],
                            'severity' => $severity,
                            'case' => $probe['case'] ?? "Unexpected HTTP {$statusCode} for {$path}",
                            'cloudflare_flagged' => $cf,
                        ];
                    }

                    if ($runner === 'chunk_check' && $ok && ($probe['extract_chunks'] ?? false)) {
                        $chunkResult = $this->probeChunks($targetUrl, $response->body(), $emit, $cacheMode);
                        $suitePassed += $chunkResult['passed'];
                        $suiteFailed += $chunkResult['failed'];
                        foreach ($chunkResult['issues'] as $issue) {
                            $detectedIssues[$issue['code']] = $issue;
                            $suiteFailures[] = [
                                'case' => $issue['case'],
                                'severity' => $issue['severity'],
                                'code' => $issue['code'],
                            ];
                        }
                    }
                } catch (ConnectionException $exception) {
                    $suiteFailed++;
                    $code = ($probe['code'] ?? strtoupper($suite['name'])).'-CONN';
                    $suiteFailures[] = [
                        'case' => $probe['case'] ?? "Connect {$path}",
                        'severity' => 'critical',
                        'code' => $code,
                    ];
                    $detectedIssues[$code] = [
                        'code' => $code,
                        'suite' => $suite['name'],
                        'severity' => 'critical',
                        'case' => 'Could not connect to '.$url.': '.$exception->getMessage(),
                        'cloudflare_flagged' => false,
                    ];
                    $emit("[fail] {$suite['name']} · {$path} -> connection error [CRITICAL: {$code}]");
                } catch (Throwable $exception) {
                    $suiteFailed++;
                    $code = ($probe['code'] ?? strtoupper($suite['name'])).'-ERR';
                    $suiteFailures[] = [
                        'case' => $probe['case'] ?? "Probe {$path}",
                        'severity' => 'major',
                        'code' => $code,
                    ];
                    $detectedIssues[$code] = [
                        'code' => $code,
                        'suite' => $suite['name'],
                        'severity' => 'major',
                        'case' => $exception->getMessage(),
                        'cloudflare_flagged' => false,
                    ];
                    $emit("[fail] {$suite['name']} · {$path} -> {$exception->getMessage()} [MAJOR: {$code}]");
                }
            }

            $suiteTotal = $suitePassed + $suiteFailed;
            $total += $suiteTotal;
            $passed += $suitePassed;
            $failed += $suiteFailed;

            foreach ($suiteFailures as $failure) {
                if ($failure['severity'] === 'critical') {
                    $critical++;
                } elseif ($failure['severity'] === 'major') {
                    $major++;
                } else {
                    $minor++;
                }
            }

            $hasMajor = collect($suiteFailures)->contains(
                fn (array $failure): bool => in_array($failure['severity'], ['major', 'critical'], true)
            );

            $duration = max(1, (int) round(microtime(true) - $suiteStarted));
            $suites[] = [
                'name' => $suite['name'],
                'total' => $suiteTotal,
                'passed' => $suitePassed,
                'failed' => $suiteFailed,
                'duration' => $duration,
                'status' => $suiteFailed === 0 ? 'passed' : ($hasMajor ? 'major' : 'minor'),
            ];

            $emit(sprintf(
                '[suite %d/%d] %-14s %d/%d %s',
                $index + 1,
                $suiteCount,
                $suite['name'],
                $suitePassed,
                $suiteTotal,
                $suiteFailed === 0 ? 'PASS' : "{$suiteFailed} FAIL"
            ));
        }

        if ($cfChallenged && ! isset($detectedIssues['LIVE-CF403'])) {
            $detectedIssues['LIVE-CF403'] = [
                'code' => 'LIVE-CF403',
                'suite' => 'Edge',
                'severity' => 'minor',
                'case' => 'Cloudflare challenge observed during live HTTP probes',
                'cloudflare_flagged' => true,
            ];
            $minor++;
        }

        return $this->finalizeResult($environment, $runner, $cacheMode, $command, [
            'suites' => $suites,
            'total' => $total,
            'passed' => $passed,
            'failed' => $failed,
            'critical' => $critical,
            'major' => $major,
            'minor' => $minor,
            'cloudflare_challenged' => $cfChallenged,
            'detected_issues' => array_values($detectedIssues),
        ], $startedAt, $emit, $logLines);
    }

    /**
     * @return list<array{name: string, probes: list<array<string, mixed>>}>
     */
    private function probePlan(string $runner): array
    {
        return match ($runner) {
            'playwright_smoke' => [
                [
                    'name' => 'Site Pages Smoke',
                    'probes' => [
                        ['path' => '/', 'case' => 'Home page responds', 'code' => 'SMOKE-HOME', 'severity' => 'critical'],
                        ['path' => '/login', 'case' => 'Login page responds', 'code' => 'SMOKE-LOGIN', 'severity' => 'major'],
                        ['path' => '/cart', 'case' => 'Cart page responds', 'code' => 'SMOKE-CART', 'severity' => 'major'],
                        ['path' => '/search?q=pipe', 'case' => 'Search page responds', 'code' => 'SMOKE-SEARCH', 'severity' => 'major'],
                    ],
                ],
                [
                    'name' => 'Header/Nav/Footer Crawl',
                    'probes' => [
                        ['path' => '/', 'case' => 'Primary nav shell loads', 'code' => 'SMOKE-NAV', 'severity' => 'minor'],
                        ['path' => '/account', 'case' => 'Account entry responds or redirects', 'code' => 'SMOKE-ACCOUNT', 'severity' => 'minor', 'expect' => 'success_or_auth'],
                    ],
                ],
            ],
            'chunk_check' => [
                [
                    'name' => 'No-Cache HTML & JS Chunks',
                    'probes' => [
                        [
                            'path' => '/',
                            'case' => 'Fresh HTML with no-cache',
                            'code' => 'CHUNK-HTML',
                            'severity' => 'critical',
                            'extract_chunks' => true,
                        ],
                    ],
                ],
            ],
            'seo_redirect_check' => [
                [
                    'name' => 'SEO & Legacy Redirects',
                    'probes' => [
                        ['path' => '/cart', 'case' => 'Legacy /cart is reachable or redirects', 'code' => 'SEO-CART', 'severity' => 'major', 'follow_redirects' => false, 'expect' => 'redirect_or_success'],
                        ['path' => '/checkout', 'case' => 'Legacy /checkout is reachable or redirects', 'code' => 'SEO-CHECKOUT', 'severity' => 'major', 'follow_redirects' => false, 'expect' => 'redirect_or_success'],
                    ],
                ],
            ],
            default => [
                [
                    'name' => 'Login',
                    'probes' => [
                        ['path' => '/login', 'case' => 'Login page responds', 'code' => 'LOGIN-PAGE', 'severity' => 'critical'],
                    ],
                ],
                [
                    'name' => 'Registration',
                    'probes' => [
                        ['path' => '/register', 'case' => 'Registration page responds', 'code' => 'REG-PAGE', 'severity' => 'major', 'expect' => 'success_or_missing'],
                    ],
                ],
                [
                    'name' => 'Search',
                    'probes' => [
                        ['path' => '/search?q=pipe', 'case' => 'Search results respond', 'code' => 'SEARCH-PAGE', 'severity' => 'major'],
                    ],
                ],
                [
                    'name' => 'Category',
                    'probes' => [
                        ['path' => '/', 'case' => 'Storefront home / category shell responds', 'code' => 'CAT-HOME', 'severity' => 'critical'],
                    ],
                ],
                [
                    'name' => 'Checkout',
                    'probes' => [
                        ['path' => '/cart', 'case' => 'Cart responds', 'code' => 'CHECKOUT-CART', 'severity' => 'major'],
                        ['path' => '/checkout', 'case' => 'Checkout responds or redirects', 'code' => 'CHECKOUT-PAGE', 'severity' => 'major', 'expect' => 'success_or_auth'],
                    ],
                ],
                [
                    'name' => 'Orders',
                    'probes' => [
                        ['path' => '/account/orders', 'case' => 'Orders area responds or redirects to auth', 'code' => 'ORDERS-PAGE', 'severity' => 'minor', 'expect' => 'success_or_auth'],
                    ],
                ],
                [
                    'name' => 'Navigation',
                    'probes' => [
                        ['path' => '/', 'case' => 'Primary navigation shell responds', 'code' => 'NAV-HOME', 'severity' => 'minor'],
                    ],
                ],
            ],
        };
    }

    private function statusIsAcceptable(int $status, string $expect): bool
    {
        return match ($expect) {
            'redirect_or_success' => ($status >= 200 && $status < 400) || in_array($status, [301, 302, 303, 307, 308], true),
            'success_or_auth' => ($status >= 200 && $status < 400) || in_array($status, [401, 403], true),
            'success_or_missing' => ($status >= 200 && $status < 400) || $status === 404,
            default => $status >= 200 && $status < 400,
        };
    }

    /**
     * Internal live hosts are often reached by IP while presenting a www.* certificate.
     * Curl error 60 (subject name mismatch) is expected unless verification is relaxed.
     */
    public function shouldRelaxSsl(string $targetUrl): bool
    {
        if (filter_var(config('qa.worker.insecure_ssl'), FILTER_VALIDATE_BOOL)) {
            return true;
        }

        $host = parse_url($targetUrl, PHP_URL_HOST);

        return is_string($host) && filter_var($host, FILTER_VALIDATE_IP) !== false;
    }

    private function liveHttp(string $targetUrl): PendingRequest
    {
        $request = Http::connectTimeout((float) config('qa.worker.connect_timeout', 3))
            ->timeout((float) config('qa.worker.timeout', 12));

        if ($this->shouldRelaxSsl($targetUrl)) {
            $request = $request->withoutVerifying();
        }

        return $request;
    }

    /**
     * @param  Closure(string): void  $emit
     * @return array<string, string>
     */
    private function pnpmProcessEnv(string $environment, string $cacheMode, string $targetUrl, Closure $emit): array
    {
        $processEnv = [
            'QA_TARGET' => $environment,
            'QA_CACHE_MODE' => $cacheMode,
            'FORCE_COLOR' => '0',
            'CI' => '1',
            'PLAYWRIGHT_BASE_URL' => $targetUrl,
        ];

        if ($this->shouldRelaxSsl($targetUrl)) {
            $processEnv['NODE_TLS_REJECT_UNAUTHORIZED'] = '0';
            $emit('['.now()->format('H:i:s').'] [live] TLS verify relaxed for IP/internal target (NODE_TLS_REJECT_UNAUTHORIZED=0).');
        }

        $path = $this->augmentedPath();
        if ($path !== null) {
            $processEnv['Path'] = $path;
            $processEnv['PATH'] = $path;
            $emit('['.now()->format('H:i:s').'] [live] PATH augmented for Node/pnpm ('.$this->pathPrependSummary().').');
        }

        return $processEnv;
    }

    private function looksLikeMissingNode(string $output): bool
    {
        $lower = strtolower($output);

        return str_contains($lower, "'node' is not recognized")
            || str_contains($lower, 'node is not recognized')
            || str_contains($lower, 'node: not found')
            || (str_contains($lower, 'node') && str_contains($lower, 'not recognized as an internal or external command'));
    }

    private function augmentedPath(): ?string
    {
        $prepend = $this->pathPrependDirectories();
        if ($prepend === []) {
            return null;
        }

        $current = (string) (getenv('Path') ?: getenv('PATH') ?: '');
        $merged = array_values(array_unique(array_filter([
            ...$prepend,
            ...preg_split('/;+/', $current) ?: [],
        ], fn (string $dir): bool => $dir !== '')));

        return implode(';', $merged);
    }

    /**
     * @return list<string>
     */
    private function pathPrependDirectories(): array
    {
        $dirs = [];

        $nodeBin = config('qa.worker.node_bin');
        if (is_string($nodeBin) && $nodeBin !== '') {
            $dirs[] = is_dir($nodeBin) ? $nodeBin : dirname($nodeBin);
        }

        $prepend = config('qa.worker.path_prepend');
        if (is_string($prepend) && $prepend !== '') {
            foreach (preg_split('/;+/', $prepend) ?: [] as $dir) {
                $dir = trim((string) $dir);
                if ($dir !== '') {
                    $dirs[] = $dir;
                }
            }
        }

        foreach (['C:\\laragon\\bin\\nodejs'] as $laragonNode) {
            if (is_dir($laragonNode) && (is_file($laragonNode.'\\node.exe') || is_file($laragonNode.'/node'))) {
                $dirs[] = $laragonNode;
            }
        }

        return array_values(array_unique(array_filter(
            $dirs,
            fn (string $dir): bool => is_dir($dir)
        )));
    }

    private function pathPrependSummary(): string
    {
        return implode('; ', array_slice($this->pathPrependDirectories(), 0, 3));
    }

    private function looksLikeCloudflareChallenge(Response $response): bool
    {
        if (str_contains(strtolower((string) $response->header('cf-mitigated')), 'challenge')) {
            return true;
        }

        $body = strtolower($response->body());

        return str_contains($body, 'cf-browser-verification')
            || str_contains($body, 'attention required')
            || str_contains($body, 'just a moment');
    }

    /**
     * @return array{passed: int, failed: int, issues: list<array{code: string, suite: string, severity: string, case: string, cloudflare_flagged: bool}>}
     */
    private function probeChunks(string $targetUrl, string $html, Closure $emit, string $cacheMode): array
    {
        preg_match_all('#/_next/static/[^"\'\s>]+\.js#', $html, $matches);
        $chunks = array_values(array_unique($matches[0] ?? []));
        $chunks = array_slice($chunks, 0, 8);

        if ($chunks === []) {
            $emit('[chunk-check] No /_next/static/*.js references found in HTML.');

            return [
                'passed' => 0,
                'failed' => 1,
                'issues' => [[
                    'code' => 'CHUNK-NONE',
                    'suite' => 'No-Cache HTML & JS Chunks',
                    'severity' => 'major',
                    'case' => 'Home HTML did not reference Next.js static chunks',
                    'cloudflare_flagged' => false,
                ]],
            ];
        }

        $passed = 0;
        $failed = 0;
        $issues = [];
        $headers = $cacheMode === 'no-cache'
            ? ['Cache-Control' => 'no-cache', 'Pragma' => 'no-cache']
            : [];

        foreach ($chunks as $chunkPath) {
            $url = $targetUrl.$chunkPath;

            try {
                $response = $this->liveHttp($targetUrl)
                    ->withHeaders($headers)
                    ->get($url);

                if ($response->successful()) {
                    $passed++;
                    $emit("[chunk-check] {$chunkPath} -> HTTP {$response->status()} [PASS]");
                } else {
                    $failed++;
                    $code = 'CHUNK-'.$response->status();
                    $issues[] = [
                        'code' => $code,
                        'suite' => 'No-Cache HTML & JS Chunks',
                        'severity' => 'major',
                        'case' => "Chunk {$chunkPath} returned HTTP {$response->status()}",
                        'cloudflare_flagged' => false,
                    ];
                    $emit("[chunk-check] {$chunkPath} -> HTTP {$response->status()} [FAIL]");
                }
            } catch (Throwable $exception) {
                $failed++;
                $issues[] = [
                    'code' => 'CHUNK-CONN',
                    'suite' => 'No-Cache HTML & JS Chunks',
                    'severity' => 'critical',
                    'case' => "Chunk {$chunkPath}: ".$exception->getMessage(),
                    'cloudflare_flagged' => false,
                ];
                $emit("[chunk-check] {$chunkPath} -> connection error [FAIL]");
            }
        }

        return compact('passed', 'failed', 'issues');
    }
}
