<?php

namespace App\Console\Commands;

use App\Jobs\RunScheduledQaSuite;
use App\Models\QaScheduledJob;
use Cron\CronExpression;
use Illuminate\Console\Command;
use Throwable;

class DispatchDueQaSchedules extends Command
{
    protected $signature = 'qa:dispatch-due-schedules';

    protected $description = 'Dispatch enabled QA scheduled jobs whose cron expression is due';

    public function handle(): int
    {
        $due = 0;

        QaScheduledJob::query()
            ->where('enabled', true)
            ->orderBy('id')
            ->each(function (QaScheduledJob $job) use (&$due): void {
                if (! $this->isDue($job)) {
                    return;
                }

                RunScheduledQaSuite::dispatch($job->id);
                $due++;
                $this->info("Dispatched schedule #{$job->id}: {$job->name}");
            });

        if ($due === 0) {
            $this->line('No due QA schedules.');
        }

        return self::SUCCESS;
    }

    private function isDue(QaScheduledJob $job): bool
    {
        try {
            $cron = new CronExpression($job->cron_expression);
        } catch (Throwable) {
            return false;
        }

        if (! $cron->isDue(now())) {
            return false;
        }

        if ($job->last_run_at !== null && $job->last_run_at->greaterThanOrEqualTo(now()->startOfMinute())) {
            return false;
        }

        return true;
    }
}
