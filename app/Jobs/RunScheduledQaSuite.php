<?php

namespace App\Jobs;

use App\Models\QaScheduledJob;
use App\Services\QaSuiteRunner;
use App\Services\QaWebhookDispatcher;
use Cron\CronExpression;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunScheduledQaSuite implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int|string $scheduledJobId) {}

    public function handle(QaSuiteRunner $runner, QaWebhookDispatcher $webhooks): void
    {
        $job = QaScheduledJob::query()->find($this->scheduledJobId);

        if ($job === null || ! $job->enabled) {
            return;
        }

        $result = $runner->run(
            $job->environment,
            $job->runner_type,
            $job->cache_mode,
            pause: false,
        );

        $run = $runner->persist($result, scheduled: true);
        $webhooks->dispatchForRun($run, fromSchedule: true);

        $job->last_run_at = now();

        try {
            $job->next_run_at = (new CronExpression($job->cron_expression))->getNextRunDate();
        } catch (Throwable) {
            $job->next_run_at = null;
        }

        $job->save();
    }
}
