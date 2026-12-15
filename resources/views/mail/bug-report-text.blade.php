Hello Team,

A new QA incident report has been logged in the QA Report Tracking Sheet.

Description: {{ $report->description ?: '—' }}
Test Case ID: {{ $report->test_case_id }}
Module / Feature: {{ $report->module_feature ?: '—' }}
Status: {{ $report->status }}
Page Link: {{ $report->page_link ?: '—' }}
Test Procedure:
{{ $report->test_procedure ?: '—' }}

Expected Result:
{{ $report->expected_result ?: '—' }}

Actual Result:
{{ $report->actual_result ?: '—' }}

Conclusion:
{{ $report->conclusion ?: '—' }}

Environment: {{ $report->environment ?: '—' }}
Tester: {{ $report->tester ?: '—' }}
Test Date: {{ $report->test_date?->format('Y-m-d') ?: '—' }}
Remarks:
{{ $report->remarks ?: '—' }}

Screenshots attached: {{ $screenshotCount ?? 0 }}

View Report: {{ $viewUrl }}

Regards,
QA Report Automation
