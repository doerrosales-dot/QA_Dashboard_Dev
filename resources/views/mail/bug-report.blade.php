<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>[QA] Incident Report - {{ $report->test_case_id }}</title>
</head>
<body style="margin:0;padding:0;background:#ffffff;color:#202124;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;">
    <div style="max-width:720px;margin:0 auto;padding:24px 16px;">
        <p style="margin:0 0 16px;">Hello Team,</p>

        <p style="margin:0 0 20px;">
            A new <strong>QA incident report</strong> has been logged in the
            <strong>QA Report Tracking Sheet</strong>.
        </p>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;border:1px solid #dadce0;">
            @foreach ([
                'Description' => $report->description,
                'Test Case ID' => $report->test_case_id,
                'Module / Feature' => $report->module_feature,
                'Status' => $report->status,
                'Page Link' => $report->page_link,
                'Test Procedure' => $report->test_procedure,
                'Expected Result' => $report->expected_result,
                'Actual Result' => $report->actual_result,
                'Conclusion' => $report->conclusion,
                'Environment' => $report->environment,
                'Tester' => $report->tester,
                'Test Date' => $report->test_date?->format('Y-m-d'),
                'Remarks' => $report->remarks,
            ] as $label => $value)
                <tr>
                    <td style="width:180px;vertical-align:top;padding:10px 12px;border-top:1px solid #dadce0;background:#f8f9fa;font-weight:700;color:#202124;">
                        {{ $label }}
                    </td>
                    <td style="vertical-align:top;padding:10px 12px;border-top:1px solid #dadce0;@if($label === 'Status')color:{{ $statusColor }};font-weight:700;@else color:#202124;@endif">
                        @if ($label === 'Page Link' && filled($value))
                            <a href="{{ $value }}" style="color:#1a73e8;text-decoration:underline;">{{ $value }}</a>
                        @elseif (filled($value))
                            {!! nl2br(e($value)) !!}
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>

        @if (($screenshotCount ?? 0) > 0)
            <p style="margin:20px 0 0;color:#202124;">
                <strong>{{ $screenshotCount }}</strong> screenshot{{ $screenshotCount === 1 ? '' : 's' }} attached to this email.
            </p>
        @endif

        <p style="margin:24px 0 8px;">
            <a href="{{ $viewUrl }}" style="color:#1a73e8;text-decoration:underline;font-weight:700;">View Report</a>
        </p>

        <p style="margin:24px 0 0;">
            Regards,<br>
            QA Report Automation
        </p>
    </div>
</body>
</html>
