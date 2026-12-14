<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendBugReportsRequest;
use App\Http\Requests\StoreBugReportRecipientRequest;
use App\Http\Requests\StoreBugReportRequest;
use App\Http\Requests\UpdateBugReportRequest;
use App\Mail\BugReportMail;
use App\Models\QaBugReport;
use App\Models\QaBugReportRecipient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class BugReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $reports = QaBugReport::query()
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('test_case_id', 'like', "%{$search}%")
                        ->orWhere('module_feature', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('page_link', 'like', "%{$search}%")
                        ->orWhere('conclusion', 'like', "%{$search}%");
                });
            })
            ->latest('test_date')
            ->latest('id')
            ->get();

        $recipients = QaBugReportRecipient::query()
            ->orderBy('email')
            ->get();

        return view('bug-reports.index', [
            'reports' => $reports,
            'recipients' => $recipients,
            'statuses' => QaBugReport::STATUSES,
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'counts' => [
                'total' => QaBugReport::query()->count(),
                'failed' => QaBugReport::query()->where('status', 'Failed')->count(),
                'unsent' => QaBugReport::query()->whereNull('sent_at')->count(),
                'recipients' => $recipients->where('active', true)->count(),
            ],
        ]);
    }

    public function store(StoreBugReportRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['tester'] = $data['tester'] ?: 'Doer';
        $data['test_date'] = $data['test_date'] ?? now()->toDateString();

        QaBugReport::query()->create($data);

        return redirect()
            ->to(route('bug-reports.index', absolute: false))
            ->with('status', 'Bug report saved.');
    }

    public function update(UpdateBugReportRequest $request, QaBugReport $bugReport): RedirectResponse
    {
        $bugReport->update($request->validated());

        return redirect()
            ->to(route('bug-reports.index', absolute: false).'#report-'.$bugReport->id)
            ->with('status', 'Bug report updated.');
    }

    public function destroy(QaBugReport $bugReport): RedirectResponse
    {
        $bugReport->delete();

        return redirect()
            ->to(route('bug-reports.index', absolute: false))
            ->with('status', 'Bug report deleted.');
    }

    public function storeRecipient(StoreBugReportRecipientRequest $request): RedirectResponse
    {
        QaBugReportRecipient::query()->create([
            ...$request->validated(),
            'active' => true,
        ]);

        return redirect()
            ->to(route('bug-reports.index', absolute: false).'#recipients')
            ->with('status', 'Email recipient added.');
    }

    public function destroyRecipient(QaBugReportRecipient $recipient): RedirectResponse
    {
        $recipient->delete();

        return redirect()
            ->to(route('bug-reports.index', absolute: false).'#recipients')
            ->with('status', 'Email recipient removed.');
    }

    public function send(SendBugReportsRequest $request): RedirectResponse
    {
        $reports = QaBugReport::query()
            ->whereIn('id', $request->validated('report_ids'))
            ->orderBy('test_case_id')
            ->get();

        $recipients = QaBugReportRecipient::query()
            ->active()
            ->whereIn('id', $request->validated('recipient_ids'))
            ->orderBy('email')
            ->get();

        if ($reports->isEmpty() || $recipients->isEmpty()) {
            return redirect()
                ->to(route('bug-reports.index', absolute: false))
                ->with('status', 'Select at least one active report and one recipient.');
        }

        $recipientEmails = $recipients->pluck('email')->all();

        foreach ($reports as $report) {
            Mail::to($recipientEmails)->send(new BugReportMail($report));
        }

        QaBugReport::query()
            ->whereIn('id', $reports->pluck('id'))
            ->update(['sent_at' => now()]);

        $message = 'Sent '.$reports->count().' incident report(s) to '.$recipients->count().' recipient(s).';

        if (config('mail.default') === 'log') {
            $message .= ' Mail is currently in log mode (MAIL_MAILER=log), so messages were written to storage/logs/laravel.log instead of a real inbox. Configure SMTP in .env to deliver email.';
        }

        return redirect()
            ->to(route('bug-reports.index', absolute: false))
            ->with('status', $message);
    }
}
