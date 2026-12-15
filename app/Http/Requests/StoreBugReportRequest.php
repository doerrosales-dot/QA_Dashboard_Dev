<?php

namespace App\Http\Requests;

use App\Models\QaBugReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBugReportRequest extends FormRequest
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
        return [
            'test_case_id' => ['required', 'string', 'max:120'],
            'module_feature' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'string', Rule::in(QaBugReport::STATUSES)],
            'page_link' => ['nullable', 'string'],
            'test_procedure' => ['nullable', 'string'],
            'expected_result' => ['nullable', 'string'],
            'actual_result' => ['nullable', 'string'],
            'conclusion' => ['nullable', 'string'],
            'environment' => ['nullable', 'string', 'max:120'],
            'tester' => ['nullable', 'string', 'max:120'],
            'test_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
            'screenshots' => ['nullable', 'array', 'max:'.QaBugReport::MAX_SCREENSHOTS],
            'screenshots.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ];
    }
}
