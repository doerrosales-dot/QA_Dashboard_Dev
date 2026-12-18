<?php

namespace App\Services;

use App\Support\QaExecutionMode;

class QaWorkerHealth
{
    public function __construct(private QaLiveSuiteWorker $liveWorker) {}

    /**
     * @return array{
     *     ready: bool,
     *     mode: 'simulation'|'live_pnpm'|'live_http',
     *     summary: string,
     *     checks: list<array{key: string, ok: bool, label: string, detail: string}>
     * }
     */
    public function report(): array
    {
        $checks = [];

        $simulation = QaExecutionMode::isSimulation();
        $checks[] = [
            'key' => 'simulation',
            'ok' => true,
            'label' => 'Execution mode',
            'detail' => $simulation ? 'Simulation (in-desk catalog)' : 'Live (real probes / pnpm)',
        ];

        if ($simulation) {
            return [
                'ready' => true,
                'mode' => 'simulation',
                'summary' => 'Simulation mode is active — runner and scheduler use the in-desk catalog. No PSLite worker required.',
                'checks' => $checks,
            ];
        }

        $cwd = $this->liveWorker->workerCwd();
        $checks[] = [
            'key' => 'cwd',
            'ok' => $cwd !== null,
            'label' => 'QA_WORKER_CWD',
            'detail' => $cwd ?? 'Not set or missing package.json — live runs fall back to HTTP probes only.',
        ];

        $node = $this->liveWorker->resolveNodeBinary();
        $checks[] = [
            'key' => 'node',
            'ok' => $node !== null && (is_file($node) || $this->commandExists($node)),
            'label' => 'Node.js',
            'detail' => $node ?? 'Not found. Set QA_WORKER_NODE_BIN to node.exe.',
        ];

        $pnpm = $this->liveWorker->resolvePnpmBinary();
        $checks[] = [
            'key' => 'pnpm',
            'ok' => $pnpm !== null && (is_file($pnpm) || $this->commandExists($pnpm)),
            'label' => 'pnpm',
            'detail' => $pnpm ?? 'Not found beside Node. Install pnpm or extend QA_WORKER_PATH_PREPEND.',
        ];

        $scripts = [
            'deploy_check' => 'scripts/qa-deploy-check.ts',
            'playwright_smoke' => 'scripts/run-e2e.ts',
            'seo_redirect_check' => 'scripts/generate-test-results-pdf.ts',
            'compile_pdf' => 'scripts/compile-failed-tests-pdf.ts',
        ];

        foreach ($scripts as $runner => $relative) {
            $path = $cwd !== null ? $cwd.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative) : null;
            $ok = is_string($path) && is_file($path);
            $checks[] = [
                'key' => 'script_'.$runner,
                'ok' => $ok,
                'label' => "Script · {$runner}",
                'detail' => $ok ? $relative : ($cwd === null ? 'Skipped (no cwd)' : "Missing {$relative}"),
            ];
        }

        $checks[] = [
            'key' => 'chunk_check',
            'ok' => true,
            'label' => 'Script · chunk_check',
            'detail' => 'Uses desk HTTP probes (no PSLite chunk script required).',
        ];

        $pnpmReady = $cwd !== null
            && ($node !== null)
            && ($pnpm !== null)
            && collect($checks)->where(fn (array $c): bool => str_starts_with($c['key'], 'script_'))->every(fn (array $c): bool => $c['ok']);

        if ($pnpmReady) {
            return [
                'ready' => true,
                'mode' => 'live_pnpm',
                'summary' => 'Live worker ready — Full Deploy Check / Playwright / SEO / PDF will run from PSLite via pnpm.',
                'checks' => $checks,
            ];
        }

        return [
            'ready' => false,
            'mode' => 'live_http',
            'summary' => 'Live mode is on, but the pnpm worker is incomplete — suites fall back to HTTP probes (or fail for PDF compile). Fix the failed checks below.',
            'checks' => $checks,
        ];
    }

    private function commandExists(string $binary): bool
    {
        if (str_contains($binary, DIRECTORY_SEPARATOR) || str_contains($binary, '/') || str_contains($binary, '\\')) {
            return is_file($binary);
        }

        return true;
    }
}
