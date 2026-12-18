<?php

namespace App\Services;

use App\Models\QaAuditLog;
use App\Models\QaDefect;
use App\Models\QaTestRun;
use App\Support\DeskActor;
use App\Support\QaTargetEnvironments;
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
        $summary = ['created' => 0, 'reopened' => 0, 'linked' => 0, 'closed' => 0];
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

        $summary['closed'] = $this->closeAbsentIssues($run, array_keys($seen), $scheduled);

        return $summary;
    }

    /**
     * @param  array{code: string, suite: string, severity: string, case: string, cloudflare_flagged?: bool}  $issue
     * @return 'created'|'reopened'|'linked'
     */
    private function logIssue(QaTestRun $run, array $issue, string $code, bool $scheduled): string
    {
        $template = QaKnownDefectCatalog::find($code);

        $open = QaDefect::query()
            ->where('code', $code)
            ->where('environment', $run->environment)
            ->where('status', '!=', 'Verified Closed')
            ->latest('id')
            ->first();

        if ($open !== null) {
            $dirty = false;
            $severity = $this->normalizeSeverity($issue['severity']);

            if ($open->qa_test_run_id !== $run->id) {
                $open->qa_test_run_id = $run->id;
                $dirty = true;
            }

            // Keep severity aligned with the latest detection (e.g. Critical tooling
            // outage that later becomes a single Major case failure).
            if ($open->severity !== $severity) {
                $open->severity = $severity;
                $open->sla_due_at = $this->slaDueAt($severity);
                $dirty = true;
            }

            // Refresh dynamic (non-catalog) records so triage does not keep a stale
            // SSL/connection blurb after the worker target or tooling changed.
            if (($template['actual'] ?? null) === null && $open->actual !== $issue['case']) {
                $open->actual = $issue['case'];
                $open->title = mb_strlen($issue['case']) > 200 ? mb_substr($issue['case'], 0, 200) : $issue['case'];
                $open->steps_to_replicate = $this->defaultSteps($run, $code, $issue['case']);
                $dirty = true;
            }

            if ($dirty) {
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
        $origin = QaTargetEnvironments::url($run->environment);

        if ($templateUrl === null || $templateUrl === '') {
            return $origin;
        }

        // Public live hostname keeps catalog URLs as-is; IP/internal live remaps paths.
        if (QaTargetEnvironments::isLiveLike($run->environment) && ! $this->isIpOrigin($origin)) {
            return $templateUrl;
        }

        $path = parse_url($templateUrl, PHP_URL_PATH);
        $query = parse_url($templateUrl, PHP_URL_QUERY);
        $path = is_string($path) ? $path : '';
        $query = is_string($query) && $query !== '' ? '?'.$query : '';

        return $origin.$path.$query;
    }

    private function isIpOrigin(string $origin): bool
    {
        $host = parse_url($origin, PHP_URL_HOST);

        return is_string($host) && filter_var($host, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Close open triage cards that this runner no longer detects.
     *
     * Connection/SSL tooling defects close after any live run that does not
     * reproduce them. Other codes close only when the same runner_type runs clean.
     *
     * @param  list<string>  $presentCodes
     */
    private function closeAbsentIssues(QaTestRun $run, array $presentCodes, bool $scheduled): int
    {
        $open = QaDefect::query()
            ->where('environment', $run->environment)
            ->where('status', '!=', 'Verified Closed')
            ->get();

        $closed = 0;

        foreach ($open as $defect) {
            if (in_array($defect->code, $presentCodes, true)) {
                continue;
            }

            $isConnTooling = str_ends_with($defect->code, '-CONN')
                || str_contains((string) $defect->title, 'cURL error 60')
                || str_contains((string) $defect->actual, 'cURL error 60');

            $sameRunner = false;
            if ($defect->qa_test_run_id) {
                $previousRun = QaTestRun::query()->find($defect->qa_test_run_id);
                $sameRunner = $previousRun !== null && $previousRun->runner_type === $run->runner_type;
            }

            if (! $isConnTooling && ! $sameRunner) {
                continue;
            }

            $defect->status = 'Verified Closed';
            $defect->qa_test_run_id = $run->id;
            $defect->save();

            $this->audit(
                $scheduled,
                'defect.auto_closed',
                "Auto-closed {$defect->code} — not detected by {$run->runner_type} on ".strtoupper($run->environment),
                $defect
            );

            $closed++;
        }

        return $closed;
    }

    private function defaultSteps(QaTestRun $run, string $code, string $case): string
    {
        $target = QaTargetEnvironments::url($run->environment);

        return "1. Run {$run->command} against ".strtoupper($run->environment)." ({$target}).\n2. Observe {$code}: {$case}.";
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
