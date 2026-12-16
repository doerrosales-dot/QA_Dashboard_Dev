<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\QaBugReport;
use App\Models\QaBugReportRecipient;
use App\Models\QaDefect;
use App\Models\QaPilotMilestone;
use App\Models\QaScheduledJob;
use App\Models\QaWebhookRule;
use Database\Seeders\QaPilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteWideButtonsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QaPilotSeeder::class);
    }

    public function test_primary_navigation_pages_render_and_expose_key_actions(): void
    {
        $pages = [
            '/' => ['Bug List', 'Sync', 'Apply'],
            '/projects' => ['Project List', 'Sync', 'Apply'],
            '/documents' => ['Documents', 'Upload'],
            '/qa-pilot' => ['QA System Pilot', 'CONDITIONAL'],
            '/qa-pilot?tab=runner' => ['Full Deploy Check', 'pnpm run test:deploy', 'Save Schedule'],
            '/qa-pilot?tab=defects' => ['Defect', 'Copy Trello Summary'],
            '/qa-pilot?tab=compare' => ['Run Comparison'],
            '/qa-pilot?tab=artifacts' => ['post-deployment-report'],
            '/qa-pilot?tab=alerts' => ['Send Test Alert'],
            '/qa-pilot?tab=signoff' => ['Sign-Off'],
            '/qa-pilot?tab=pilot' => ['4-Week'],
            '/qa-pilot?tab=guide' => ['5-Layer'],
            '/error-diagnostics' => ['Error Diagnostics', 'Export Compiled PDF'],
            '/saved-triages' => ['Saved Triages', 'Open Triage Editor'],
            '/bug-reports' => ['Bug Reports', 'Send Bug Reports', 'Save Bug Report'],
        ];

        foreach ($pages as $uri => $needles) {
            $response = $this->get($uri)->assertOk();

            foreach ($needles as $needle) {
                $response->assertSee($needle, false);
            }
        }
    }

    public function test_sync_and_filter_buttons_respond(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from('/')
            ->post(route('syncs.store', absolute: false), ['return' => 'cards'])
            ->assertRedirect();

        $this->get('/?q=checkout&due=overdue')
            ->assertOk()
            ->assertSee('Clear', false);

        $this->get('/projects?q=freight')
            ->assertOk();
    }

    public function test_documents_upload_read_download_and_delete_buttons_work(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('sop.txt', 'QA SOP contents');

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'documents' => [$file],
                'title' => 'QA SOP',
            ])
            ->assertRedirect(route('documents.index', absolute: false));

        $document = Document::query()->firstOrFail();

        $this->get(route('documents.file', $document, absolute: false))->assertOk();
        $this->get(route('documents.download', $document, absolute: false))->assertOk();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('documents.destroy', $document, absolute: false))
            ->assertRedirect(route('documents.index', absolute: false));

        $this->assertDatabaseMissing('documents', ['id' => $document->id]);
    }

    public function test_bug_report_recipient_save_send_and_delete_buttons_work(): void
    {
        Mail::fake();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.recipients.store', absolute: false), [
                'email' => 'qa-lead@example.com',
                'name' => 'QA Lead',
            ])
            ->assertRedirect(route('bug-reports.index', absolute: false).'#recipients');

        $recipient = QaBugReportRecipient::query()->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.store', absolute: false), [
                'test_case_id' => 'TC-BTN-001',
                'module_feature' => 'Button smoke',
                'description' => 'Verify send path',
                'status' => 'Failed',
                'environment' => 'Live',
                'tester' => 'Doer',
                'test_date' => now()->toDateString(),
            ])
            ->assertRedirect();

        $report = QaBugReport::query()->where('test_case_id', 'TC-BTN-001')->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.send', absolute: false), [
                'report_ids' => [$report->id],
                'recipient_ids' => [$recipient->id],
            ])
            ->assertRedirect();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('bug-reports.destroy', $report, absolute: false))
            ->assertRedirect(route('bug-reports.index', absolute: false));

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('bug-reports.recipients.destroy', $recipient, absolute: false))
            ->assertRedirect(route('bug-reports.index', absolute: false).'#recipients');
    }

    public function test_qa_pilot_runner_schedule_signoff_and_report_buttons_work(): void
    {
        $this->get('/qa-pilot?tab=runner')->assertOk();

        $stream = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'local',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false));
        $stream->assertOk();
        $this->assertStringContainsString('Gate: GO', $stream->streamedContent());

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.schedules.store', absolute: false), [
                'name' => 'Button smoke schedule',
                'environment' => 'live',
                'runner_type' => 'playwright_smoke',
                'cache_mode' => 'normal',
                'cron_expression' => '0 9 * * *',
                'schedule_label' => 'Daily at 9:00 AM',
            ])
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'runner'], false));

        $schedule = QaScheduledJob::query()->where('name', 'Button smoke schedule')->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.schedules.toggle', $schedule, absolute: false))
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'runner'], false));

        $this->assertFalse($schedule->fresh()->enabled);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('qa-pilot.schedules.destroy', $schedule, absolute: false))
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'runner'], false));

        $this->get(route('qa-pilot.reports.post-deployment', absolute: false))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('qa-pilot.reports.failed-tests', absolute: false))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('qa-pilot.reports.markdown', absolute: false))
            ->assertOk()
            ->assertSee('# Deploy Check Summary');

        $milestone = QaPilotMilestone::query()->where('completed', false)->firstOrFail();
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.milestones.toggle', $milestone, absolute: false))
            ->assertRedirect();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.sign-offs.store', absolute: false), [
                'release_tag' => 'v2026.12.16-buttons',
                'environment' => 'live',
                'reviewer_name' => 'Button Tester',
                'decision' => 'GO',
                'express_wallets' => '1',
                'standard_checkout' => '1',
                'freight_liftgate' => '1',
                'cloudflare_browser' => '1',
                'notes' => 'Site-wide button smoke.',
            ])
            ->assertRedirect(route('qa-pilot.index', ['tab' => 'signoff'], false));
    }

    public function test_alerts_and_diagnostics_action_buttons_work(): void
    {
        $this->get('/qa-pilot?tab=alerts')->assertOk();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.webhooks.store', absolute: false), [
                'name' => 'Button smoke webhook',
                'channel' => 'json',
                'webhook_url' => 'https://example.com/hooks/qa',
                'trigger_no_go' => '1',
            ])
            ->assertRedirect();

        $webhook = QaWebhookRule::query()->where('name', 'Button smoke webhook')->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('qa-pilot.webhooks.test', $webhook, absolute: false))
            ->assertRedirect();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.webhooks.toggle', $webhook, absolute: false))
            ->assertRedirect();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('qa-pilot.webhooks.destroy', $webhook, absolute: false))
            ->assertRedirect();

        $this->get('/qa-pilot')->assertOk();
        $defect = QaDefect::query()->firstOrFail();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->patch(route('qa-pilot.defects.update', $defect, absolute: false), [
                'severity' => $defect->severity,
                'ownership' => $defect->ownership,
                'status' => 'In Progress',
                'root_cause' => $defect->root_cause ?: 'Button smoke update',
            ])
            ->assertRedirect();

        $this->get('/error-diagnostics')->assertOk()->assertSee('Filter');
        $this->get('/saved-triages')->assertOk()->assertSee('Open Triage Editor');
    }
}
