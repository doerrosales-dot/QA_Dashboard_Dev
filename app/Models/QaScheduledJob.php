<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class QaScheduledJob extends Model
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'environment',
        'runner_type',
        'cache_mode',
        'cron_expression',
        'schedule_label',
        'enabled',
        'last_run_at',
        'next_run_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
        ];
    }
}
