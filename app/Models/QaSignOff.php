<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QaSignOff extends Model
{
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
