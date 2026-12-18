<?php

namespace Tests\Feature;

use App\Jobs\RunScheduledQaSuite;
use App\Models\QaDefect;
use App\Models\QaScheduledJob;
use App\Models\QaTestRun;
use App\Models\QaWebhookRule;
use App\Services\QaLiveSuiteWorker;
use App\Services\QaSuiteRunner;
use App\Services\QaWebhookDispatcher;
use Database\Seeders\QaPilotSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Tests\RefreshDatabase;
use Tests\TestCase;

class OfficialReadinessBuildTest extends TestCase
{
    use RefreshDatabase;

    public function test_pilot_pages_do_not_auto_seed_demo_data(): void
    {
        $this->get('/qa-pilot')->assertOk();
        $this->get('/error-diagnostics')->assertOk();

        $this->assertDatabaseCount('qa_test_runs', 0);
        $this->assertDatabaseCount('qa_defects', 0);
    }

    public function test_simulation_banner_is_visible_on_pilot(): void
    {
        config(['qa.simulation_mode' => true]);

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('Simulation mode', false)
            ->assertSee('Switch to live mode', false);
    }

    public function test_execution_mode_can_switch_between_simulation_and_live(): void
    {
        config(['qa.simulation_mode' => true]);

        $this->from('/qa-pilot')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.execution-mode.toggle', absolute: false), [
                'mode' => 'live',
            ])
            ->assertRedirect('/qa-pilot')
            ->assertSessionHas('status');

        $this->assertFalse(session('qa.simulation_mode'));

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('Live mode', false)
            ->assertSee('Suite worker is active', false)
            ->assertSee('Switch to simulation mode', false);

        $this->from('/qa-pilot')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.execution-mode.toggle', absolute: false), [
                'mode' => 'simulation',
            ])
            ->assertRedirect('/qa-pilot');

        $this->assertTrue(session('qa.simulation_mode'));

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('Simulation mode', false)
            ->assertSee('Switch to live mode', false);
    }

    public function test_stream_run_marks_simulation_and_can_trigger_webhooks(): void
    {
        config(['qa.pass_rate_alert_threshold' => 100.0]);

        Http::fake([
            'https://example.com/*' => Http::response(['ok' => true], 200),
        ]);

        QaWebhookRule::query()->create([
            'name' => 'NO-GO Slack',
            'channel' => 'json',
            'webhook_url' => 'https://example.com/hooks/qa',
            'trigger_no_go' => true,
            'trigger_regression' => false,
            'trigger_pass_rate' => true,
            'trigger_scheduled_fail' => false,
            'enabled' => true,
            'last_status' => 'Ready',
        ]);

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();
        $this->assertStringContainsString('[simulation]', $body);
        $this->assertStringContainsString('Gate:', $body);

        $this->assertDatabaseCount('qa_test_runs', 1);

        Http::assertSent(fn ($request) => $request->url() === 'https://example.com/hooks/qa');
    }

    public function test_live_mode_stream_run_uses_http_suite_worker(): void
    {
        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => null,
            'qa.environments.live' => 'https://storefront.test',
        ]);

        Http::fake([
            'https://storefront.test/*' => Http::response('<html><script src="/_next/static/chunks/main.js"></script></html>', 200),
            'https://example.com/*' => Http::response(['ok' => true], 200),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();
        $this->assertStringContainsString('[live]', $body);
        $this->assertStringContainsString('[probe]', $body);
        $this->assertStringContainsString('Gate:', $body);
        $this->assertStringNotContainsString('[simulation]', $body);

        $this->assertDatabaseCount('qa_test_runs', 1);
        $this->assertDatabaseHas('qa_test_runs', [
            'environment' => 'live',
            'runner_type' => 'deploy_check',
        ]);
    }

    public function test_live_worker_relaxes_tls_for_ip_targets(): void
    {
        $worker = app(QaLiveSuiteWorker::class);

        config(['qa.worker.insecure_ssl' => false]);
        $this->assertTrue($worker->shouldRelaxSsl('https://192.168.2.176'));
        $this->assertTrue($worker->shouldRelaxSsl('http://10.0.0.5'));
        $this->assertFalse($worker->shouldRelaxSsl('https://www.plumbersstock.com'));

        config(['qa.worker.insecure_ssl' => true]);
        $this->assertTrue($worker->shouldRelaxSsl('https://www.plumbersstock.com'));
    }

    public function test_live_www_target_is_selectable_and_probes_public_host(): void
    {
        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => null,
            'qa.worker.insecure_ssl' => false,
            'qa.environments.live' => 'https://192.168.2.176',
            'qa.environments.live_www' => 'https://www.plumbersstock.com',
        ]);

        Http::fake([
            'https://www.plumbersstock.com/*' => Http::response('<html>ok</html>', 200),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $this->get('/qa-pilot?tab=runner')
            ->assertOk()
            ->assertSee('Live (www)', false)
            ->assertSee('https://www.plumbersstock.com', false)
            ->assertSee('Live (internal)', false);

        $body = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live_www',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false))->streamedContent();

        $this->assertStringContainsString('Environment: live_www (https://www.plumbersstock.com)', $body);
        $this->assertStringContainsString('[probe]', $body);
        $this->assertDatabaseHas('qa_test_runs', [
            'environment' => 'live_www',
            'runner_type' => 'deploy_check',
        ]);
    }

    public function test_live_chunk_check_against_ip_target_uses_http_probes(): void
    {
        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => null,
            'qa.worker.insecure_ssl' => true,
            'qa.environments.live' => 'https://192.168.2.176',
        ]);

        Http::fake([
            'https://192.168.2.176/' => Http::response(
                '<html><script src="/_next/static/chunks/main.js"></script></html>',
                200
            ),
            'https://192.168.2.176/_next/static/chunks/main.js' => Http::response('console.log(1)', 200),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'chunk_check',
            'cache_mode' => 'no-cache',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();
        $this->assertStringContainsString('TLS verify relaxed', $body);
        $this->assertStringContainsString('[chunk-check]', $body);
        $this->assertStringContainsString('Gate:', $body);
        $this->assertStringNotContainsString('CHUNK-HTML-CONN', $body);

        $this->assertDatabaseHas('qa_test_runs', [
            'environment' => 'live',
            'runner_type' => 'chunk_check',
            'status' => 'passed',
        ]);
    }

    public function test_successful_chunk_check_auto_closes_stale_ssl_conn_defects(): void
    {
        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => null,
            'qa.worker.insecure_ssl' => true,
            'qa.environments.live' => 'https://192.168.2.176',
        ]);

        $stale = QaDefect::query()->create([
            'code' => 'CHUNK-HTML-CONN',
            'title' => "Could not connect to http://192.168.2.176/: cURL error 60: SSL: no alternative certificate subject name matches target IPv4 address '192.168.2.176'",
            'suite' => 'No-Cache HTML & JS Chunks',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com',
            'expected' => 'The check passes.',
            'actual' => 'cURL error 60',
            'severity' => 'Critical',
            'ownership' => 'Frontend - PSLite',
            'status' => 'Open',
            'cloudflare_flagged' => false,
        ]);

        Http::fake([
            'https://192.168.2.176/' => Http::response(
                '<html><script src="/_next/static/chunks/main.js"></script></html>',
                200
            ),
            'https://192.168.2.176/_next/static/chunks/main.js' => Http::response('console.log(1)', 200),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $body = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'chunk_check',
            'cache_mode' => 'no-cache',
        ], false))->streamedContent();

        $this->assertStringContainsString('Auto-closed 1 resolved issue(s)', $body);
        $this->assertSame('Verified Closed', $stale->fresh()->status);
    }

    public function test_live_mode_uses_pnpm_worker_when_cwd_is_configured(): void
    {
        $cwd = storage_path('framework/testing/pslite-worker');
        @mkdir($cwd.'/test-results/deploy-check', 0777, true);
        file_put_contents($cwd.'/package.json', '{"name":"pslite-test"}');
        file_put_contents(
            $cwd.'/test-results/deploy-check/deploy-check-latest.md',
            implode("\n", [
                '# QA deploy check',
                '',
                '| Suite | Result | Passed | Failed | Report |',
                '| --- | --- | ---: | ---: | --- |',
                '| Login | **Passed** | 72 | 0 | `test-results/login/login-test-results-latest.pdf` |',
                '| Registration | **Passed** | 60 | 0 | `test-results/register/register-test-results-latest.pdf` |',
                '| Search | **Failed** | 108 | 2 | `test-results/search/search-test-results-latest.pdf` |',
                '',
            ])
        );

        // Fresh markdown so the worker does not treat a prior report as this run's result.
        touch($cwd.'/test-results/deploy-check/deploy-check-latest.md');

        config([
            'qa.simulation_mode' => false,
            'qa.worker.cwd' => $cwd,
            'qa.worker.node_bin' => 'C:\\laragon\\bin\\nodejs\\node.exe',
            'qa.worker.path_prepend' => 'C:\\laragon\\bin\\nodejs',
            'qa.environments.live' => 'https://192.168.2.176',
        ]);

        Process::fake([
            '*' => Process::result(
                output: "QA deploy check\n======== Summary ========\nPassed  Login  72 passed, 0 failed\n",
                errorOutput: '',
                exitCode: 1,
            ),
        ]);

        $this->withSession(['qa.simulation_mode' => false]);

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();
        $this->assertStringContainsString('qa-deploy-check.ts', $body);
        $this->assertStringContainsString('--base-url=https://192.168.2.176', $body);
        $this->assertStringContainsString('NODE_TLS_REJECT_UNAUTHORIZED=0', $body);
        $this->assertStringContainsString('PATH augmented for Node/pnpm', $body);
        $this->assertStringContainsString('[pnpm]', $body);
        $this->assertStringContainsString('Gate:', $body);

        $this->assertDatabaseCount('qa_test_runs', 1);
        $run = QaTestRun::query()->first();
        $this->assertNotNull($run);
        $this->assertSame(242, $run->total_tests);
        $this->assertSame(240, $run->passed_tests);
        $this->assertSame(2, $run->failed_tests);
    }

    public function test_due_schedules_are_dispatched_by_artisan_command(): void
    {
        Queue::fake();

        $job = QaScheduledJob::query()->create([
            'name' => 'Every minute smoke',
            'environment' => 'local',
            'runner_type' => 'chunk_check',
            'cache_mode' => 'normal',
            'cron_expression' => '* * * * *',
            'schedule_label' => 'Every minute',
            'enabled' => true,
            'last_run_at' => null,
            'next_run_at' => null,
        ]);

        $this->artisan('qa:dispatch-due-schedules')
            ->expectsOutputToContain("Dispatched schedule #{$job->id}")
            ->assertSuccessful();

        Queue::assertPushed(RunScheduledQaSuite::class, fn (RunScheduledQaSuite $queued): bool => $queued->scheduledJobId === $job->id);
    }

    public function test_scheduled_job_persists_run_and_updates_schedule(): void
    {
        $job = QaScheduledJob::query()->create([
            'name' => 'Local chunk',
            'environment' => 'local',
            'runner_type' => 'chunk_check',
            'cache_mode' => 'normal',
            'cron_expression' => '0 8 * * *',
            'schedule_label' => 'Daily 8am',
            'enabled' => true,
        ]);

        (new RunScheduledQaSuite($job->id))->handle(
            app(QaSuiteRunner::class),
            app(QaWebhookDispatcher::class),
        );

        $this->assertDatabaseCount('qa_test_runs', 1);
        $this->assertDatabaseCount('qa_defects', 0);
        $this->assertNotNull($job->fresh()->last_run_at);
        $this->assertSame('passed', QaTestRun::query()->first()->status);
    }

    public function test_explicit_seeder_still_loads_demo_catalog(): void
    {
        $this->seed(QaPilotSeeder::class);

        $this->assertGreaterThan(0, QaTestRun::query()->count());
        $this->get('/qa-pilot')->assertOk()->assertSee('CONDITIONAL');
    }
}
