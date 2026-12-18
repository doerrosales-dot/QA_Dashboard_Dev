<?php

namespace App\Models;

use App\Support\ChinaTime;
use App\Support\QaTargetEnvironments;
use Illuminate\Database\Eloquent\Relations\HasMany;
use MongoDB\Laravel\Eloquent\Model;

class QaTestRun extends Model
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'environment',
        'runner_type',
        'cache_mode',
        'command',
        'status',
        'gate',
        'total_tests',
        'passed_tests',
        'failed_tests',
        'pass_rate',
        'flake_rate',
        'duration_seconds',
        'critical_count',
        'major_count',
        'minor_count',
        'cloudflare_challenged',
        'suites_json',
        'log_output',
        'started_at',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pass_rate' => 'float',
            'cloudflare_challenged' => 'boolean',
            'suites_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<QaDefect, $this>
     */
    public function defects(): HasMany
    {
        return $this->hasMany(QaDefect::class);
    }

    public static function computeGate(int $critical, int $major): string
    {
        if ($critical > 0) {
            return 'NO-GO';
        }

        if ($major > 0) {
            return 'CONDITIONAL';
        }

        return 'GO';
    }

    /**
     * Compact label for compare dropdowns (readable first; id last).
     */
    public function compareOptionLabel(): string
    {
        $when = ChinaTime::format($this->started_at ?? $this->created_at) ?? 'unknown time';
        $env = QaTargetEnvironments::label((string) $this->environment);
        $rate = number_format((float) $this->pass_rate, 1);

        return "{$env} · {$when} · {$rate}% · {$this->gate}";
    }

    public function shortId(): string
    {
        $id = (string) $this->id;

        return strlen($id) > 8 ? substr($id, -8) : $id;
    }
}
