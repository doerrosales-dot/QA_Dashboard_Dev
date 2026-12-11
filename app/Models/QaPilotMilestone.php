<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QaPilotMilestone extends Model
{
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
