<?php

namespace App\Services;

use App\Models\QaAuditLog;
use App\Models\QaTestRun;
use App\Models\QaWebhookRule;
use App\Support\DeskActor;
use Illuminate\Support\Facades\Http;
use Throwable;

class QaWebhookDispatcher
{
    /**
     * @return list<array{rule: string, status: string}>
     */
    public function dispatchForRun(QaTestRun $run, bool $fromSchedule = false): array
    {
        $results = [];

        $rules = QaWebhookRule::query()->where('enabled', true)->get();

        foreach ($rules as $rule) {
            if (! $this->shouldTrigger($rule, $run, $fromSchedule)) {
                continue;
            }

            $status = $this->deliver($rule, $run, $fromSchedule);
            $results[] = ['rule' => $rule->name, 'status' => $status];
        }

        return $results;
    }

    public function deliver(QaWebhookRule $rule, ?QaTestRun $run = null, bool $fromSchedule = false, bool $isTest = false): string
    {
        $payload = [
            'text' => $isTest
                ? "[QA-PS-001 Test Alert] PlumbersStock.com QA Dashboard webhook check ({$rule->name})."
                : $this->messageForRun($rule, $run, $fromSchedule),
            'channel' => $rule->channel,
            'timestamp' => now()->toIso8601String(),
            'simulation_mode' => (bool) config('qa.simulation_mode'),
        ];

        if ($run !== null) {
            $payload['run'] = [
                'id' => $run->id,
                'environment' => $run->environment,
                'runner_type' => $run->runner_type,
                'gate' => $run->gate,
                'pass_rate' => $run->pass_rate,
                'status' => $run->status,
            ];
        }

        $statusText = 'Simulated (placeholder URL)';

        if (! str_contains($rule->webhook_url, 'placeholder')) {
            try {
                $response = Http::timeout(6)->post($rule->webhook_url, $payload);
                $statusText = $response->successful()
                    ? 'Delivered (HTTP '.$response->status().')'
                    : 'Failed (HTTP '.$response->status().')';
            } catch (Throwable $e) {
                $statusText = 'Error: '.$e->getMessage();
            }
        }

        $rule->last_triggered_at = now();
        $rule->last_status = $statusText;
        $rule->save();

        QaAuditLog::record(
            $fromSchedule ? 'Scheduler' : DeskActor::name(),
            $fromSchedule ? 'System' : DeskActor::role(),
            $isTest ? 'webhook.tested' : 'webhook.triggered',
            ($isTest ? 'Tested' : 'Triggered')." webhook \"{$rule->name}\" -> {$statusText}",
            'QaWebhookRule',
            $rule->id
        );

        return $statusText;
    }

    private function shouldTrigger(QaWebhookRule $rule, QaTestRun $run, bool $fromSchedule): bool
    {
        if ($rule->trigger_no_go && $run->gate === 'NO-GO') {
            return true;
        }

        if ($rule->trigger_scheduled_fail && $fromSchedule && in_array($run->gate, ['NO-GO', 'CONDITIONAL'], true)) {
            return true;
        }

        if ($rule->trigger_pass_rate && (float) $run->pass_rate < (float) config('qa.pass_rate_alert_threshold')) {
            return true;
        }

        if ($rule->trigger_regression && $this->isRegression($run)) {
            return true;
        }

        return false;
    }

    private function isRegression(QaTestRun $run): bool
    {
        $previous = QaTestRun::query()
            ->where('environment', $run->environment)
            ->where('runner_type', $run->runner_type)
            ->where('id', '<', $run->id)
            ->latest('id')
            ->first();

        if ($previous === null) {
            return false;
        }

        return (float) $run->pass_rate < (float) $previous->pass_rate
            || ($previous->gate === 'GO' && $run->gate !== 'GO');
    }

    private function messageForRun(QaWebhookRule $rule, ?QaTestRun $run, bool $fromSchedule): string
    {
        if ($run === null) {
            return "[QA-PS-001] Alert from {$rule->name}";
        }

        $source = $fromSchedule ? 'scheduled' : 'manual';

        return sprintf(
            '[QA-PS-001 %s] %s %s on %s → Gate %s (%.2f%% pass)%s',
            strtoupper($source),
            $run->runner_type,
            $run->status,
            strtoupper($run->environment),
            $run->gate,
            $run->pass_rate,
            config('qa.simulation_mode') ? ' [simulation]' : ''
        );
    }
}
