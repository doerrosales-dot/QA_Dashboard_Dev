<?php

namespace App\Models;

use Database\Factories\QaBugReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QaBugReport extends Model
{
    /** @use HasFactory<QaBugReportFactory> */
    use HasFactory;

    public const STATUSES = [
        'Failed',
        'Passed',
        'For Clarification',
        'Blocked',
        'In Progress',
        'Retest',
        'Closed',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'test_case_id',
        'module_feature',
        'description',
        'status',
        'page_link',
        'test_procedure',
        'expected_result',
        'actual_result',
        'conclusion',
        'environment',
        'tester',
        'test_date',
        'remarks',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'test_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function wasSent(): bool
    {
        return $this->sent_at !== null;
    }
}
