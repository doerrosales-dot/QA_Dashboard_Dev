<?php

namespace App\Console\Commands;

use App\Services\QaWorkerHealth;
use Illuminate\Console\Command;

class CheckQaWorker extends Command
{
    protected $signature = 'qa:worker-check {--json : Output machine-readable JSON}';

    protected $description = 'Validate QA live worker readiness (cwd, Node, pnpm, PSLite scripts)';

    public function handle(QaWorkerHealth $health): int
    {
        $report = $health->report();

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $report['ready'] ? self::SUCCESS : self::FAILURE;
        }

        $this->info($report['summary']);
        $this->newLine();
        $this->table(
            ['Status', 'Check', 'Detail'],
            collect($report['checks'])->map(fn (array $check): array => [
                $check['ok'] ? 'OK' : 'FAIL',
                $check['label'],
                $check['detail'],
            ])->all()
        );

        $this->newLine();
        $this->line('Mode: '.$report['mode']);
        $this->line('Tip: keep QUEUE_CONNECTION=sync (or run queue:work) so scheduled live suites actually execute.');
        $this->line('Tip: run `php artisan schedule:work` (or Windows Task Scheduler every minute) for due schedules.');

        return $report['ready'] ? self::SUCCESS : self::FAILURE;
    }
}
