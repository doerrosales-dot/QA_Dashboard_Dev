<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class QaSignOff extends Model
{
    protected $connection = 'mongodb';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'release_tag',
        'environment',
        'reviewer_name',
        'decision',
        'checklist_json',
        'notes',
        'signed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checklist_json' => 'array',
            'signed_at' => 'datetime',
        ];
    }
}
