<?php

namespace App\Mail;

use App\Models\QaBugReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class BugReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public QaBugReport $report) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address'),
                'QA Report Automation',
            ),
            subject: sprintf(
                '[QA] Incident Report - %s [%s]',
                $this->report->test_case_id,
                $this->report->status,
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.bug-report',
            text: 'mail.bug-report-text',
            with: [
                'report' => $this->report,
                'viewUrl' => url('/bug-reports#report-'.$this->report->id),
                'statusColor' => $this->statusColor($this->report->status),
                'screenshotCount' => count($this->report->screenshotPaths()),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        foreach ($this->report->screenshotPaths() as $index => $path) {
            if (! str_starts_with($path, QaBugReport::SCREENSHOT_DIRECTORY.'/')) {
                continue;
            }

            if (! Storage::disk(QaBugReport::SCREENSHOT_DISK)->exists($path)) {
                continue;
            }

            $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'png';

            $attachments[] = Attachment::fromStorageDisk(QaBugReport::SCREENSHOT_DISK, $path)
                ->as(sprintf(
                    '%s-screenshot-%d.%s',
                    preg_replace('/[^A-Za-z0-9_-]+/', '-', $this->report->test_case_id) ?: 'report',
                    $index + 1,
                    $extension,
                ));
        }

        return $attachments;
    }

    private function statusColor(string $status): string
    {
        return match ($status) {
            'Failed', 'Blocked' => '#c5221f',
            'Passed', 'Closed' => '#137333',
            'In Progress', 'Retest' => '#b06000',
            default => '#3c4043',
        };
    }
}
