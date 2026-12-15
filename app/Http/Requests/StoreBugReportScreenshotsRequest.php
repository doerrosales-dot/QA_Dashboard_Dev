<?php

namespace App\Http\Requests;

use App\Models\QaBugReport;
use Illuminate\Foundation\Http\FormRequest;

class StoreBugReportScreenshotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var QaBugReport $report */
        $report = $this->route('bugReport');
        $remaining = max(0, QaBugReport::MAX_SCREENSHOTS - count($report->screenshotPaths()));

        return [
            'screenshots' => ['required', 'array', 'min:1', 'max:'.max(1, $remaining)],
            'screenshots.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'screenshots.max' => 'Each bug report can include up to '.QaBugReport::MAX_SCREENSHOTS.' screenshots.',
        ];
    }
}
