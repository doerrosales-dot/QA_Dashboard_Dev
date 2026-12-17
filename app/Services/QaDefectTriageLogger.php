<?php

namespace App\Services;

use App\Models\QaAuditLog;
use App\Models\QaDefect;
use App\Models\QaTestRun;
use App\Support\DeskActor;
use Illuminate\Support\Carbon;

class QaDefectTriageLogger
{
    /**
     * Open a triage record for each detected issue.
     *
     * An issue that is already open is linked to this run. A verified-closed
     * issue that is detected again is reopened. Nothing is duplicated.
     *
     * @param  list<array{
     *     code: string,
     *     suite: string,
     *     severity: string,
     *     case: string,
     *     cloudflare_flagged?: bool
     * }>  $issues
     * @return array{created: int, reopened: int, linked: int}
     */
    public function log(QaTestRun $run, array $issues, bool $scheduled): array
    {
        $summary = ['created' => 0, 'reopened' => 0, 'linked' => 0];
        $seen = [];

        foreach ($issues as $issue) {
            $code = trim($issue['code']);

            if ($code === '' || isset($seen[$code])) {
                continue;
            }

            $seen[$code] = true;
            $outcome = $this->logIssue($run, $issue, $code, $scheduled);
            $summary[$outcome]++;
        }

        return $summary;
    }

    /**
     * @param  array{code: string, suite: string, severity: string, case: string, cloudflare_flagged?: bool}  $issue
     * @return 'created'|'reopened'|'linked'
     */
    private function logIssue(QaTestRun $run, array $issue, string $code, bool $scheduled): string
    {
        $open = QaDefect::query()
            ->where('code', $code)
            ->where('environment', $run->environment)
            ->where('status', '!=', 'Verified Closed')
            ->latest('id')
            ->first();

        if ($open !== null) {
            if ($open->qa_test_run_id !== $run->id) {
                $open->qa_test_run_id = $run->id;
                $open->save();
            }

            return 'linked';
        }

        $closed = QaDefect::query()
            ->where('code', $code)
            ->where('environment', $run->environment)
            ->where('status', 'Verified Closed')
            ->latest('id')
            ->first();

        if ($closed !== null) {
            $closed->status = 'Open';
            $closed->qa_test_run_id = $run->id;
            $closed->sla_due_at = $this->slaDueAt($closed->severity);
            $closed->save();

            $this->audit(
                $scheduled,
                'defect.reopened',
                "Reopened {$closed->code} after {$run->runner_type} detected it again on ".strtoupper($run->environment),
                $closed
            );

            return 'reopened';
        }

        $template = QaKnownDefectCatalog::find($code);
        $severity = $this->normalizeSeverity($issue['severity']);
        $title = $template['title'] ?? $issue['case'];

        if (mb_strlen($title) > 200) {
            $title = mb_substr($title, 0, 200);
        }

        $defect = QaDefect::query()->create([
            'qa_test_run_id' => $run->id,
            'code' => $code,
            'business_rule_id' => $template['business_rule_id'] ?? null,
            'title' => $title,
            'suite' => $template['suite'] ?? $issue['suite'],
            'environment' => $run->environment,
            'url' => $this->urlFor($run, $template['url'] ?? null),
            'http_status' => $template['http_status'] ?? null,
            'expected' => $template['expected'] ?? 'The check passes.',
            'actual' => $template['actual'] ?? $issue['case'],
            'stack_trace' => $template['stack_trace'] ?? null,
            'steps_to_replicate' => $template['steps_to_replicate'] ?? $this->defaultSteps($run, $code, $issue['case']),
            'root_cause' => $template['root_cause'] ?? null,
            'recommended_fix' => $template['recommended_fix'] ?? null,
            'screenshot_path' => $template['screenshot_path'] ?? null,
            'severity' => $severity,
            'ownership' => $template['ownership'] ?? 'Frontend - PSLite',
            'status' => 'Open',
            'cloudflare_flagged' => (bool) ($issue['cloudflare_flagged'] ?? $template['cloudflare_flagged'] ?? false),
            'sla_due_at' => $this->slaDueAt($severity),
        ]);

        $this->audit(
            $scheduled,
            'defect.created',
            "Logged defect {$defect->code} from {$run->runner_type} on ".strtoupper($run->environment)." ({$defect->severity})",
            $defect
        );

        return 'created';
    }

    private function normalizeSeverity(string $severity): string
    {
        $normalized = ucfirst(strtolower($severity));

        if (! in_array($normalized, QaDefect::SEVERITIES, true)) {
            return 'Major';
        }

        return $normalized;
    }

    private function slaDueAt(string $severity): ?Carbon
    {
        return match ($severity) {
            'Critical' => now()->addHour(),
            'Major' => now()->addDay(),
            default => null,
        };
    }

    private function urlFor(QaTestRun $run, ?string $templateUrl): string
    {
        $origin = match ($run->environment) {
            'local' => 'http://localhost:3000',
            'dev' => 'http://dev.lite.plumbersstock.com',
            default => 'https://www.plumbersstock.com',
        };

        if ($templateUrl === null || $templateUrl === '' || $run->environment === 'live') {
            return $templateUrl !== null && $templateUrl !== '' ? $templateUrl : $origin;
        }

        $path = parse_url($templateUrl, PHP_URL_PATH);
        $query = parse_url($templateUrl, PHP_URL_QUERY);
        $path = is_string($path) ? $path : '';
        $query = is_string($query) && $query !== '' ? '?'.$query : '';

        return $origin.$path.$query;
    }

    private function defaultSteps(QaTestRun $run, string $code, string $case): string
    {
        return "1. Run {$run->command} against ".strtoupper($run->environment).".\n2. Observe {$code}: {$case}.";
    }

    private function audit(bool $scheduled, string $action, string $summary, QaDefect $defect): void
    {
        QaAuditLog::record(
            $scheduled ? 'Scheduler' : DeskActor::name(),
            $scheduled ? 'System' : DeskActor::role(),
            $action,
            $summary,
            'QaDefect',
            $defect->id,
            $defect->title
        );
    }
}
