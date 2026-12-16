<?php

namespace Tests\Feature;

use App\Jobs\RunScheduledQaSuite;
use App\Models\QaScheduledJob;
use App\Models\QaTestRun;
use App\Models\QaWebhookRule;
use App\Services\QaSuiteRunner;
use App\Services\QaWebhookDispatcher;
use Database\Seeders\QaPilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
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
            ->assertSee('QA_SIMULATION_MODE', false);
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
