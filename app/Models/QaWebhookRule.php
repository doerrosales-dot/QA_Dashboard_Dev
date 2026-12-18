<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class QaWebhookRule extends Model
{
    protected $connection = 'mongodb';

    public const CHANNELS = [
        'slack' => 'Slack Webhook',
        'teams' => 'Microsoft Teams',
        'json' => 'Generic JSON Webhook',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'channel',
        'webhook_url',
        'trigger_no_go',
        'trigger_regression',
        'trigger_pass_rate',
        'trigger_scheduled_fail',
        'enabled',
        'last_triggered_at',
        'last_status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_no_go' => 'boolean',
            'trigger_regression' => 'boolean',
            'trigger_pass_rate' => 'boolean',
            'trigger_scheduled_fail' => 'boolean',
            'enabled' => 'boolean',
            'last_triggered_at' => 'datetime',
        ];
    }
}
