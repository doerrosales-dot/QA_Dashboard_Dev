<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class QaPilotMilestone extends Model
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'week',
        'week_title',
        'title',
        'owner',
        'completed',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week' => 'integer',
            'completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }
}
