<?php

namespace Tests\Feature;

use App\Jobs\RunScheduledQaSuite;
use App\Models\QaAuditLog;
use App\Models\QaDefect;
use App\Models\QaScheduledJob;
use App\Models\QaTestRun;
use App\Services\QaSuiteRunner;
use App\Services\QaWebhookDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaDeployCheckTriageTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_deploy_check_logs_detected_issues_into_defect_triage(): void
    {
        $this->travelTo('2026-12-16 10:00:00');

        $body = $this->streamSuite('live', 'deploy_check');

        $this->assertStringContainsString('[fail] Checkout · Legacy /checkout returns 404 instead of redirecting to /checkout-v2', $body);
        $this->assertStringContainsString('[triage] Logged 4 detected issue(s) to Defect Triage.', $body);

        $this->assertDatabaseCount('qa_defects', 4);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'LIVE-SRCH08',
            'environment' => 'live',
            'suite' => 'Search',
            'severity' => 'Minor',
            'status' => 'Open',
            'cloudflare_flagged' => false,
        ]);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'LIVE-CO002 / NL012',
            'suite' => 'Checkout',
            'severity' => 'Major',
            'status' => 'Open',
            'ownership' => 'Edge / CDN / Nginx',
        ]);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'NL146b / NL146',
            'severity' => 'Major',
            'status' => 'Open',
            'title' => 'Express wallet shipping mismatch allows charge without address',
        ]);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'LIVE-CF403',
            'severity' => 'Minor',
            'status' => 'Open',
            'cloudflare_flagged' => true,
        ]);

        $checkout = QaDefect::query()->where('code', 'LIVE-CO002 / NL012')->first();
        $search = QaDefect::query()->where('code', 'LIVE-SRCH08')->first();

        $this->assertNotNull($checkout);
        $this->assertNotNull($search);
        $this->assertNotNull($checkout->qa_test_run_id);
        $this->assertSame('2026-12-17 10:00:00', $checkout->sla_due_at?->format('Y-m-d H:i:s'));
        $this->assertNull($search->sla_due_at);
        $this->assertSame(4, QaAuditLog::query()->where('action', 'defect.created')->where('actor_name', 'Test Operator')->count());

        $this->get('/qa-pilot?tab=defects')
            ->assertOk()
            ->assertSee('Runner and scheduler failures are logged here automatically.')
            ->assertSee('LIVE-CO002 / NL012')
            ->assertSee('NL146b / NL146')
            ->assertSee('LIVE-SRCH08')
            ->assertSee('LIVE-CF403');

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('CONDITIONAL')
            ->assertSee('0 Critical · 2 Major · 1 Minor');
    }

    public function test_running_the_same_suite_again_does_not_duplicate_open_defects(): void
    {
        $this->streamSuite('live', 'deploy_check');
        $body = $this->streamSuite('live', 'deploy_check');

        $this->assertStringContainsString('4 detected issue(s) already open in Defect Triage.', $body);
        $this->assertDatabaseCount('qa_defects', 4);
        $this->assertSame(4, QaAuditLog::query()->where('action', 'defect.created')->count());
    }

    public function test_detected_issue_reopens_a_verified_closed_defect(): void
    {
        QaDefect::query()->create([
            'code' => 'LIVE-SRCH08',
            'title' => 'Facet filter count mismatches collection/color chips',
            'suite' => 'Search',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/search',
            'expected' => 'Collection and color facet counts match the visible chip totals.',
            'actual' => 'Facet filter count mismatches the collection/color chips.',
            'severity' => 'Minor',
            'ownership' => 'Frontend - PSLite',
            'status' => 'Verified Closed',
            'cloudflare_flagged' => false,
        ]);

        $body = $this->streamSuite('live', 'deploy_check');

        $this->assertStringContainsString('[triage] Logged 3 detected issue(s) and reopened 1 in Defect Triage.', $body);
        $this->assertSame(1, QaDefect::query()->where('code', 'LIVE-SRCH08')->count());
        $this->assertSame('Open', QaDefect::query()->where('code', 'LIVE-SRCH08')->value('status'));
        $this->assertDatabaseHas('qa_audit_logs', [
            'action' => 'defect.reopened',
            'actor_name' => 'Test Operator',
        ]);
        $this->assertDatabaseCount('qa_defects', 4);
    }

    public function test_scheduled_live_deploy_check_logs_detected_issues(): void
    {
        $job = QaScheduledJob::query()->create([
            'name' => 'Daily Live Production Smoke Check',
            'environment' => 'live',
            'runner_type' => 'deploy_check',
            'cache_mode' => 'normal',
            'cron_expression' => '0 8 * * *',
            'schedule_label' => 'Daily at 8:00 AM',
            'enabled' => true,
        ]);

        (new RunScheduledQaSuite($job->id))->handle(
            app(QaSuiteRunner::class),
            app(QaWebhookDispatcher::class),
        );

        $this->assertDatabaseCount('qa_defects', 4);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'LIVE-CO002 / NL012',
            'environment' => 'live',
            'status' => 'Open',
            'severity' => 'Major',
        ]);
        $this->assertDatabaseHas('qa_audit_logs', [
            'action' => 'defect.created',
            'actor_name' => 'Scheduler',
            'actor_role' => 'System',
        ]);

        $run = QaTestRun::query()->where('runner_type', 'deploy_check')->first();

        $this->assertNotNull($run);
        $this->assertStringContainsString('[triage] Logged 4 detected issue(s) to Defect Triage.', (string) $run->log_output);
    }

    public function test_green_local_deploy_check_does_not_log_defects(): void
    {
        $body = $this->streamSuite('local', 'deploy_check');

        $this->assertStringNotContainsString('[triage]', $body);
        $this->assertStringNotContainsString('[fail]', $body);
        $this->assertDatabaseCount('qa_defects', 0);
    }

    public function test_live_seo_redirect_check_logs_the_checkout_defect(): void
    {
        $body = $this->streamSuite('live', 'seo_redirect_check');

        $this->assertStringContainsString('[triage] Logged 1 detected issue(s) to Defect Triage.', $body);
        $this->assertDatabaseCount('qa_defects', 1);
        $this->assertDatabaseHas('qa_defects', [
            'code' => 'LIVE-CO002 / NL012',
            'severity' => 'Major',
            'status' => 'Open',
            'environment' => 'live',
        ]);

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('CONDITIONAL')
            ->assertSee('0 Critical · 1 Major · 0 Minor');
    }

    public function test_live_playwright_smoke_logs_cloudflare_without_flipping_the_gate(): void
    {
        $body = $this->streamSuite('live', 'playwright_smoke');

        $this->assertStringContainsString('[triage] Logged 1 detected issue(s) to Defect Triage.', $body);
        $this->assertDatabaseCount('qa_defects', 1);

        $defect = QaDefect::query()->where('code', 'LIVE-CF403')->first();

        $this->assertNotNull($defect);
        $this->assertTrue($defect->cloudflare_flagged);
        $this->assertSame('Minor', $defect->severity);
        $this->assertSame('Open', $defect->status);

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('0 Critical · 0 Major · 0 Minor')
            ->assertDontSee('CONDITIONAL');
    }

    private function streamSuite(string $environment, string $runner): string
    {
        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => $environment,
            'runner' => $runner,
            'cache_mode' => 'normal',
        ], false));

        $response->assertOk();

        return $response->streamedContent();
    }
}
