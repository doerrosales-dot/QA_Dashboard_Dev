<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendBugReportsRequest extends FormRequest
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
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer', 'exists:qa_bug_reports,id'],
            'recipient_ids' => ['required', 'array', 'min:1'],
            'recipient_ids.*' => ['integer', 'exists:qa_bug_report_recipients,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_ids.required' => 'Select at least one bug report to send.',
            'recipient_ids.required' => 'Select at least one email recipient.',
        ];
    }
}
