<?php

namespace Tests\Feature;

use App\Services\QaLiveSuiteWorker;
use App\Services\QaWorkerHealth;
use Illuminate\Support\Facades\Process;
use Tests\RefreshDatabase;
use Tests\TestCase;

class QaWorkerHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_check_reports_simulation_as_ready(): void
    {
        config(['qa.simulation_mode' => true]);

        $this->artisan('qa:worker-check')
            ->expectsOutputToContain('Simulation mode is active')
            ->assertSuccessful();
    }

    public function test_worker_check_detects_ready_pnpm_worker(): void
    {
        $cwd = storage_path('framework/testing/pslite-worker-health');
        @mkdir($cwd.'/scripts', 0777, true);
        file_put_contents($cwd.'/package.json', '{"name":"pslite-test"}');
        foreach ([
            'qa-deploy-check.ts',
            'run-e2e.ts',
            'generate-test-results-pdf.ts',
            'compile-failed-tests-pdf.ts',
        ] as $script) {
            file_put_contents($cwd.'/scripts/'.$script, '// stub');
        }

        $nodeDir = storage_path('framework/testing/fake-node');
        @mkdir($nodeDir, 0777, true);
        file_put_contents($nodeDir.'/node.exe', '');
        file_put_contents($nodeDir.'/pnpm.CMD', '');

        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => $cwd,
            'qa.worker.node_bin' => $nodeDir.'/node.exe',
            'qa.worker.path_prepend' => $nodeDir,
        ]);

        $report = app(QaWorkerHealth::class)->report();

        $this->assertTrue($report['ready']);
        $this->assertSame('live_pnpm', $report['mode']);

        $this->artisan('qa:worker-check')
            ->expectsOutputToContain('Live worker ready')
            ->assertSuccessful();
    }

    public function test_runner_page_shows_worker_readiness_panel(): void
    {
        config(['qa.simulation_mode' => true]);

        $this->get('/qa-pilot?tab=runner')
            ->assertOk()
            ->assertSee('Worker · SIMULATION', false)
            ->assertSee('php artisan qa:worker-check', false);
    }

    public function test_live_deploy_command_uses_absolute_pnpm_when_configured(): void
    {
        $cwd = storage_path('framework/testing/pslite-worker-abs');
        @mkdir($cwd.'/test-results/deploy-check', 0777, true);
        file_put_contents($cwd.'/package.json', '{"name":"pslite-test"}');
        file_put_contents(
            $cwd.'/test-results/deploy-check/deploy-check-latest.md',
            implode("\n", [
                '| Suite | Result | Passed | Failed | Report |',
                '| --- | --- | ---: | ---: | --- |',
                '| Login | **Passed** | 10 | 0 | `x.pdf` |',
            ])
        );
        touch($cwd.'/test-results/deploy-check/deploy-check-latest.md');

        $nodeDir = storage_path('framework/testing/fake-node-abs');
        @mkdir($nodeDir, 0777, true);
        $pnpm = $nodeDir.DIRECTORY_SEPARATOR.'pnpm.CMD';
        file_put_contents($nodeDir.DIRECTORY_SEPARATOR.'node.exe', '');
        file_put_contents($pnpm, '');

        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => $cwd,
            'qa.worker.node_bin' => $nodeDir.DIRECTORY_SEPARATOR.'node.exe',
            'qa.worker.path_prepend' => $nodeDir,
            'qa.environments.live' => 'https://www.plumbersstock.com',
        ]);

        Process::fake([
            '*' => Process::result(output: "ok\n", errorOutput: '', exitCode: 0),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $body = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false))->streamedContent();

        $this->assertStringContainsString('pnpm.CMD', $body);
        $this->assertStringContainsString('qa-deploy-check.ts', $body);

        $this->assertSame($pnpm, app(QaLiveSuiteWorker::class)->resolvePnpmBinary());
    }
}
