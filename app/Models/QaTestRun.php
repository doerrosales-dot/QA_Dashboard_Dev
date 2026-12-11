<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QaTestRun extends Model
{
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
}
