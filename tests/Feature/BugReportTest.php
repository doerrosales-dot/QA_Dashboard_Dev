<?php

namespace Tests\Feature;

use App\Mail\BugReportMail;
use App\Models\QaBugReport;
use App\Models\QaBugReportRecipient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BugReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_bug_reports_page_is_listed_in_navigation_and_loads(): void
    {
        $this->get('/bug-reports')
            ->assertOk()
            ->assertSee('Bug Reports')
            ->assertSee('QA Report Tracking Table')
            ->assertSee('Recipient List')
            ->assertSee('New Bug Report');
    }

    public function test_user_can_create_a_bug_report_matching_excel_fields(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.store', absolute: false), [
                'test_case_id' => 'TC-PROSTOCK-AUTH-001',
                'module_feature' => 'Authentication / ProStock Access Control',
                'description' => 'Logged-out users can still access ProStock.',
                'status' => 'Failed',
                'page_link' => 'https://www.plumbersstock.com/prostock/',
                'test_procedure' => "1. Log in.\n2. Log out.\n3. Open ProStock.",
                'expected_result' => 'Redirect to login.',
                'actual_result' => 'ProStock still opens.',
                'conclusion' => 'Defect confirmed.',
                'environment' => 'Live',
                'tester' => 'Doer',
                'test_date' => '2026-12-11',
                'remarks' => 'Missing session invalidation.',
            ])
            ->assertRedirect(route('bug-reports.index', absolute: false));

        $this->assertDatabaseHas('qa_bug_reports', [
            'test_case_id' => 'TC-PROSTOCK-AUTH-001',
            'status' => 'Failed',
            'tester' => 'Doer',
        ]);

        $this->get('/bug-reports')
            ->assertOk()
            ->assertSee('TC-PROSTOCK-AUTH-001')
            ->assertSee('Authentication / ProStock Access Control');
    }

    public function test_user_can_add_recipients_and_send_selected_bug_reports(): void
    {
        Mail::fake();

        $report = QaBugReport::factory()->create([
            'test_case_id' => 'TC_HDR_001',
            'module_feature' => 'Header / Logo Navigation',
        ]);

        $recipient = QaBugReportRecipient::factory()->create([
            'email' => 'dev-team@example.com',
            'name' => 'Dev Team',
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.recipients.store', absolute: false), [
                'email' => 'qa-lead@example.com',
                'name' => 'QA Lead',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('qa_bug_report_recipients', [
            'email' => 'qa-lead@example.com',
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.send', absolute: false), [
                'report_ids' => [$report->id],
                'recipient_ids' => [$recipient->id],
            ])
            ->assertRedirect(route('bug-reports.index', absolute: false));

        Mail::assertSent(BugReportMail::class, function (BugReportMail $mail) use ($recipient, $report): bool {
            return $mail->hasTo($recipient->email)
                && $mail->report->is($report)
                && $mail->report->test_case_id === 'TC_HDR_001'
                && $mail->envelope()->subject === '[QA] Incident Report - TC_HDR_001 ['.$report->status.']';
        });

        $this->assertNotNull($report->fresh()->sent_at);

        config(['mail.default' => 'log']);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from(route('bug-reports.index', absolute: false))
            ->post(route('bug-reports.send', absolute: false), [
                'report_ids' => [$report->id],
                'recipient_ids' => [$recipient->id],
            ])
            ->assertRedirect(route('bug-reports.index', absolute: false))
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'MAIL_MAILER=log'));
    }

    public function test_send_requires_selected_reports_and_recipients(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from(route('bug-reports.index', absolute: false))
            ->post(route('bug-reports.send', absolute: false), [])
            ->assertRedirect(route('bug-reports.index', absolute: false))
            ->assertSessionHasErrors(['report_ids', 'recipient_ids']);
    }

    public function test_send_form_is_separate_from_delete_actions(): void
    {
        $report = QaBugReport::factory()->create();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.send', absolute: false), [
                '_method' => 'DELETE',
            ])
            ->assertStatus(405);

        $this->get('/bug-reports')
            ->assertOk()
            ->assertSee('id="send-bug-reports-form"', false)
            ->assertSee('form="send-bug-reports-form"', false)
            ->assertSee(route('bug-reports.destroy', $report, absolute: false), false);
    }

    public function test_bug_reports_page_has_no_nested_forms_and_buttons_hit_correct_routes(): void
    {
        Mail::fake();

        $report = QaBugReport::factory()->create([
            'test_case_id' => 'TC-NEST-001',
        ]);
        $recipient = QaBugReportRecipient::factory()->create([
            'email' => 'nest-check@example.com',
        ]);

        $html = $this->get('/bug-reports')->assertOk()->getContent();

        preg_match_all('/<\/?form\b[^>]*>/i', $html, $matches);
        $depth = 0;
        $maxDepth = 0;
        foreach ($matches[0] as $tag) {
            if (str_starts_with(strtolower($tag), '</')) {
                $depth--;
            } else {
                $depth++;
                $maxDepth = max($maxDepth, $depth);
            }
        }

        $this->assertSame(0, $depth, 'Form tags are unbalanced on the Bug Reports page.');
        $this->assertSame(1, $maxDepth, 'Nested forms were detected on the Bug Reports page.');
        $this->assertStringContainsString('id="send-bug-reports-form"', $html);
        $this->assertStringContainsString('form="send-bug-reports-form"', $html);
        $this->assertStringContainsString('action="'.route('bug-reports.send', absolute: false).'"', $html);
        $this->assertStringContainsString('action="'.route('bug-reports.destroy', $report, absolute: false).'"', $html);
        $this->assertStringContainsString('action="'.route('bug-reports.recipients.destroy', $recipient, absolute: false).'"', $html);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('bug-reports.destroy', $report, absolute: false))
            ->assertRedirect(route('bug-reports.index', absolute: false));

        $this->assertDatabaseMissing('qa_bug_reports', ['id' => $report->id]);

        $replacement = QaBugReport::factory()->create(['test_case_id' => 'TC-NEST-002']);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('bug-reports.send', absolute: false), [
                'report_ids' => [$replacement->id],
                'recipient_ids' => [$recipient->id],
            ])
            ->assertRedirect(route('bug-reports.index', absolute: false));

        Mail::assertSent(BugReportMail::class);
        $this->assertNotNull($replacement->fresh()->sent_at);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('bug-reports.recipients.destroy', $recipient, absolute: false))
            ->assertRedirect();

        $this->assertDatabaseMissing('qa_bug_report_recipients', ['id' => $recipient->id]);
    }
}
