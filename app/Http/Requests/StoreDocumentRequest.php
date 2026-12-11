<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:200'],
            'documents' => ['required', 'array', 'min:1', 'max:20'],
            'documents.*' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,doc,docx,txt,md,rtf,odt,csv,xls,xlsx,ppt,pptx',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'documents.required' => 'Choose at least one document file to upload.',
            'documents.max' => 'You can upload up to 20 files at once.',
            'documents.*.mimes' => 'Supported formats: PDF, Word (DOC/DOCX), TXT, MD, RTF, ODT, CSV, Excel, and PowerPoint.',
            'documents.*.max' => 'Each document must be 20 MB or smaller.',
        ];
    }
}
