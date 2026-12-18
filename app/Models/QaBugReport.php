<?php

namespace App\Models;

use Database\Factories\QaBugReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;
use MongoDB\Laravel\Eloquent\Model;

class QaBugReport extends Model
{
    /** @use HasFactory<QaBugReportFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    public const STATUSES = [
        'Failed',
        'Passed',
        'For Clarification',
        'Blocked',
        'In Progress',
        'Retest',
        'Closed',
    ];

    public const SCREENSHOT_DISK = 'local';

    public const SCREENSHOT_DIRECTORY = 'bug-report-screenshots';

    public const MAX_SCREENSHOTS = 5;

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
        'screenshot_paths',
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
            'screenshot_paths' => 'array',
        ];
    }

    public function wasSent(): bool
    {
        return $this->sent_at !== null;
    }

    /**
     * @return list<string>
     */
    public function screenshotPaths(): array
    {
        $paths = $this->screenshot_paths;

        if (! is_array($paths)) {
            return [];
        }

        return array_values(array_filter($paths, fn ($path): bool => is_string($path) && $path !== ''));
    }

    public function hasScreenshots(): bool
    {
        return $this->screenshotPaths() !== [];
    }

    public function screenshotUrl(int $index): ?string
    {
        $paths = $this->screenshotPaths();

        if (! isset($paths[$index])) {
            return null;
        }

        return route('bug-reports.screenshots.show', [
            'bugReport' => $this,
            'index' => $index,
        ], false);
    }

    public function deleteScreenshotFiles(): void
    {
        foreach ($this->screenshotPaths() as $path) {
            if (str_starts_with($path, self::SCREENSHOT_DIRECTORY.'/')) {
                Storage::disk(self::SCREENSHOT_DISK)->delete($path);
            }
        }

        $this->screenshot_paths = [];
    }
}
