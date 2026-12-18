<?php

namespace Tests\Feature;

use App\Models\QaDefect;
use App\Models\QaPilotMilestone;
use App\Models\QaSignOff;
use App\Models\QaTestRun;
use Database\Seeders\QaPilotMilestoneSeeder;
use Database\Seeders\QaPilotSeeder;
use Tests\RefreshDatabase;
use Tests\TestCase;

class QaPilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_qa_pilot_dashboard_seeds_and_renders_all_modules(): void
    {
        $this->seed(QaPilotSeeder::class);

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee('Quality Assurance (QA) System &amp; Pilot Plan - PlumbersStock.com', false)
            ->assertSee('CONDITIONAL')
            ->assertSee('7 Core Functional Suites (Live)')
            ->assertSee('Manual Browser Verification Required')
            ->assertSee('Simulation mode', false);

        $this->get('/qa-pilot?tab=runner')
            ->assertOk()
            ->assertSee('Test Runner')
            ->assertSee('pnpm run test:deploy');

        $this->get('/qa-pilot?tab=defects')
            ->assertOk()
            ->assertSee('LIVE-CO002 / NL012')
            ->assertSee('NL146b / NL146')
            ->assertSee('Copy Trello Summary');

        $this->get('/qa-pilot?tab=compare')
            ->assertOk()
            ->assertSee('Run Comparison &amp; Regression Diff', false)
            ->assertSee('Pass rate change')
            ->assertSee('Baseline fails')
            ->assertSee('Clean');

        $this->get('/qa-pilot?tab=artifacts')
            ->assertOk()
            ->assertSee('Artifact, Screenshot &amp; Trace Viewer', false)
            ->assertSee('post-deployment-report-latest.pdf');

        $this->get('/qa-pilot?tab=alerts')
            ->assertOk()
            ->assertSee('Alerting &amp; Webhook Rules', false)
            ->assertSee('Send Test Alert');

        $this->get('/qa-pilot?tab=signoff')
            ->assertOk()
            ->assertSee('Manual Release Sign-Off Checklist')
            ->assertSee('Immutable Audit Trail')
            ->assertSee('v2026.12.11-pslite');

        $this->get('/qa-pilot?tab=pilot')
            ->assertOk()
            ->assertSee('4-Week QA Pilot Tracker')
            ->assertSee('Week 1 — Baseline & Tooling Freeze')
            ->assertSee('Week 4 — Pilot Review, KPI Audit & Full Rollout');

        $this->assertSame(12, QaPilotMilestone::query()->count());

        $this->get('/qa-pilot?tab=guide')
            ->assertOk()
            ->assertSee('5-Layer QA Pipeline');

        $this->get('/qa-pilot?tab=diagnostics')
            ->assertRedirect(route('diagnostics.index', absolute: false));

        $this->get('/error-diagnostics')
            ->assertOk()
            ->assertSee('Error Diagnostics, Possible Causes')
            ->assertSee('Steps to Replicate')
            ->assertSee('Possible Cause')
            ->assertSee('Recommended Fix / Approach')
            ->assertSee('BR-NAV-012')
            ->assertSee('live-co002-checkout-404.svg');
    }

    public function test_pilot_tracker_renders_weeks_without_demo_runs(): void
    {
        $this->seed(QaPilotMilestoneSeeder::class);
        $this->seed(QaPilotMilestoneSeeder::class);

        $this->get('/qa-pilot?tab=pilot')
            ->assertOk()
            ->assertSee('Week 1 — Baseline & Tooling Freeze')
            ->assertSee('Week 2 — Dev & Pre-Deploy Gate Integration')
            ->assertSee('Week 3 — Coverage Expansion')
            ->assertSee('Week 4 — Pilot Review, KPI Audit & Full Rollout')
            ->assertDontSee('No pilot milestones are stored for this desk yet.');

        $this->assertSame(12, QaPilotMilestone::query()->count());
    }

    public function test_compare_defaults_to_previous_baseline_and_latest_target(): void
    {
        $older = QaTestRun::query()->create([
            'environment' => 'live',
            'runner_type' => 'deploy_check',
            'cache_mode' => 'normal',
            'command' => 'pnpm run test:deploy',
            'status' => 'conditional',
            'gate' => 'CONDITIONAL',
            'total_tests' => 100,
            'passed_tests' => 99,
            'failed_tests' => 1,
            'pass_rate' => 99.0,
            'flake_rate' => 0,
            'duration_seconds' => 40,
            'critical_count' => 0,
            'major_count' => 1,
            'minor_count' => 0,
            'cloudflare_challenged' => false,
            'suites_json' => [
                ['name' => 'Checkout', 'passed' => 10, 'failed' => 1, 'total' => 11, 'duration' => 5, 'status' => 'major'],
            ],
            'log_output' => 'older',
            'started_at' => now()->subHour(),
            'finished_at' => now()->subHour()->addMinutes(5),
        ]);

        $newer = QaTestRun::query()->create([
            'environment' => 'live_www',
            'runner_type' => 'deploy_check',
            'cache_mode' => 'normal',
            'command' => 'pnpm run test:deploy',
            'status' => 'conditional',
            'gate' => 'CONDITIONAL',
            'total_tests' => 100,
            'passed_tests' => 89,
            'failed_tests' => 11,
            'pass_rate' => 89.0,
            'flake_rate' => 0,
            'duration_seconds' => 55,
            'critical_count' => 0,
            'major_count' => 3,
            'minor_count' => 0,
            'cloudflare_challenged' => false,
            'suites_json' => [
                ['name' => 'Checkout', 'passed' => 8, 'failed' => 4, 'total' => 12, 'duration' => 8, 'status' => 'major'],
            ],
            'log_output' => 'newer',
            'started_at' => now()->subMinutes(10),
            'finished_at' => now()->subMinutes(5),
        ]);

        $html = $this->get('/qa-pilot?tab=compare')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/id="base-run-deploy_check"[^>]*>.*?value="'.$older->id.'"[^>]*selected/s',
            $html
        );
        $this->assertMatchesRegularExpression(
            '/id="target-run-deploy_check"[^>]*>.*?value="'.$newer->id.'"[^>]*selected/s',
            $html
        );
        $this->assertStringContainsString('defaults to previous run', $html);
        $this->assertStringContainsString('defaults to latest run', $html);
    }

    public function test_logging_a_critical_defect_flips_release_gate_to_no_go(): void
    {
        $this->seed(QaPilotSeeder::class);

        $this->get('/qa-pilot')->assertOk()->assertSee('CONDITIONAL');

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.defects.store', absolute: false), [
                'code' => 'LIVE-P0-01',
                'title' => 'Checkout submit returns HTTP 500',
                'suite' => 'Checkout',
                'environment' => 'live',
                'url' => 'https://www.plumbersstock.com/checkout-v2',
                'http_status' => 500,
                'expected' => 'Order confirmed',
                'actual' => 'HTTP 500 server error',
                'severity' => 'Critical',
                'ownership' => 'Backend / API',
            ])
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'defects'], false));

        $this->get('/qa-pilot')->assertOk()->assertSee('NO-GO');
    }

    public function test_user_can_update_defect_triage_and_toggle_milestone_and_record_signoff(): void
    {
        $this->seed(QaPilotSeeder::class);

        $this->get('/qa-pilot')->assertOk();

        $defect = QaDefect::query()->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.defects.update', ['defect' => $defect], false), [
                'severity' => 'Minor',
                'ownership' => 'Backend / API',
                'status' => 'Verified Closed',
                'root_cause' => 'Redirect added in Nginx.',
            ])
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'defects'], false));

        $this->assertSame('Verified Closed', $defect->fresh()->status);

        $milestone = QaPilotMilestone::query()->where('completed', false)->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.milestones.toggle', ['milestone' => $milestone], false))
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'pilot'], false));

        $this->assertTrue($milestone->fresh()->completed);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.sign-offs.store', absolute: false), [
                'release_tag' => 'v2026.12.12-pslite',
                'environment' => 'live',
                'reviewer_name' => 'Ops Reviewer',
                'decision' => 'GO',
                'express_wallets' => '1',
                'standard_checkout' => '1',
                'freight_liftgate' => '1',
                'cloudflare_browser' => '1',
                'notes' => 'All live checks green.',
            ])
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'signoff'], false));

        $this->assertDatabaseHas('qa_sign_offs', [
            'release_tag' => 'v2026.12.12-pslite',
            'decision' => 'GO',
        ]);
        $this->assertGreaterThanOrEqual(2, QaSignOff::query()->count());
    }

    public function test_pdf_and_markdown_reports_download_cleanly(): void
    {
        $this->seed(QaPilotSeeder::class);

        $postDeploy = $this->get(route('qa-pilot.reports.post-deployment', absolute: false));
        $postDeploy->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $postDeploy->getContent());

        $failedPdf = $this->get(route('qa-pilot.reports.failed-tests', absolute: false));
        $failedPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $failedPdf->getContent());

        $credentialsPdf = $this->get(route('qa-pilot.reports.login-credentials', absolute: false));
        $credentialsPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $credentialsPdf->getContent());

        $markdown = $this->get(route('qa-pilot.reports.markdown', absolute: false));
        $markdown->assertOk()->assertSee('# Deploy Check Summary');
    }

    public function test_login_page_offers_credentials_pdf_download(): void
    {
        $this->flushSession();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Download login credentials PDF', false);

        $pdf = $this->get(route('login.credentials-pdf', absolute: false));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
    }

    public function test_defect_exposes_a_copy_ready_trello_card_report_without_creating_cards(): void
    {
        $this->seed(QaPilotSeeder::class);

        $this->get('/qa-pilot')->assertOk();

        $defect = QaDefect::query()->where('code', 'LIVE-SRCH08')->firstOrFail();

        $report = $defect->trelloCardReport();

        $this->assertStringStartsWith('**[Minor] LIVE-SRCH08 — ', $report);
        $this->assertStringContainsString('### Steps to replicate', $report);
        $this->assertStringContainsString('### Expected', $report);
        $this->assertStringContainsString('### Actual', $report);
        $this->assertStringContainsString('### Possible cause', $report);
        $this->assertStringContainsString('### Recommended fix', $report);

        $this->get('/qa-pilot?tab=defects')
            ->assertOk()
            ->assertSee('View Trello Card Report')
            ->assertDontSee('Push to Trello');

        $this->post('/qa-pilot/defects/'.$defect->id.'/push-trello')->assertNotFound();
    }
}
