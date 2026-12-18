<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

class QaDefect extends Model
{
    protected $connection = 'mongodb';

    public const SEVERITIES = ['Critical', 'Major', 'Minor'];

    public const OWNERSHIPS = [
        'Frontend - PSLite',
        'Backend / API',
        'Edge / CDN / Nginx',
    ];

    public const STATUSES = [
        'Open',
        'In Progress',
        'Ready for Re-Test',
        'Verified Closed',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'qa_test_run_id',
        'code',
        'business_rule_id',
        'title',
        'suite',
        'environment',
        'url',
        'http_status',
        'expected',
        'actual',
        'stack_trace',
        'steps_to_replicate',
        'root_cause',
        'recommended_fix',
        'screenshot_path',
        'trello_card_url',
        'severity',
        'ownership',
        'status',
        'cloudflare_flagged',
        'sla_due_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'cloudflare_flagged' => 'boolean',
            'sla_due_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<QaTestRun, $this>
     */
    public function testRun(): BelongsTo
    {
        return $this->belongsTo(QaTestRun::class, 'qa_test_run_id');
    }

    /**
     * Copy-ready Trello card body (Trello markdown) for this defect.
     */
    public function trelloCardReport(): string
    {
        $steps = $this->steps_to_replicate
            ? array_values(array_filter(array_map('trim', explode("\n", $this->steps_to_replicate)), fn (string $step): bool => $step !== ''))
            : ['1. Open '.$this->url.'.', '2. Verify the HTTP status and page behavior.'];

        $lines = [
            "**[{$this->severity}] {$this->code} — {$this->title}**",
            '',
            '**Business Rule:** '.($this->business_rule_id ?: 'N/A'),
            '**Environment:** '.strtoupper($this->environment).' | **Suite:** '.$this->suite,
            "**Severity:** {$this->severity} | **Owner:** {$this->ownership} | **Status:** {$this->status}",
            '**SLA:** '.$this->slaLabel(),
            '**URL:** '.$this->url.($this->http_status ? " (HTTP {$this->http_status})" : ''),
        ];

        if ($this->cloudflare_flagged) {
            $lines[] = '**Note:** Manual browser verification required (Cloudflare challenge, cf-mitigated: challenge).';
        }

        $lines[] = '';
        $lines[] = '### Steps to replicate';
        array_push($lines, ...$steps);
        $lines[] = '';
        $lines[] = '### Expected';
        $lines[] = $this->expected;
        $lines[] = '';
        $lines[] = '### Actual';
        $lines[] = $this->actual;
        $lines[] = '';
        $lines[] = '### Possible cause';
        $lines[] = $this->root_cause ?: 'Pending analysis.';
        $lines[] = '';
        $lines[] = '### Recommended fix';
        $lines[] = $this->recommended_fix ?: 'Pending.';

        if ($this->stack_trace) {
            $lines[] = '';
            $lines[] = '### Stack trace';
            $lines[] = '```';
            $lines[] = $this->stack_trace;
            $lines[] = '```';
        }

        return implode("\n", $lines);
    }

    public function slaLabel(): string
    {
        if ($this->status === 'Verified Closed') {
            return 'Closed';
        }

        if ($this->severity === 'Minor' || $this->sla_due_at === null) {
            return 'Next sprint';
        }

        if ($this->sla_due_at->isPast()) {
            return 'Overdue by '.$this->sla_due_at->diffForHumans(null, true);
        }

        return $this->sla_due_at->diffForHumans(null, true).' left';
    }

    public function screenshotUrl(): ?string
    {
        if (! is_string($this->screenshot_path) || $this->screenshot_path === '') {
            return null;
        }

        if (str_starts_with($this->screenshot_path, 'images/')) {
            return '/'.$this->screenshot_path;
        }

        return route('qa-pilot.defects.screenshot', ['defect' => $this], false);
    }
}
