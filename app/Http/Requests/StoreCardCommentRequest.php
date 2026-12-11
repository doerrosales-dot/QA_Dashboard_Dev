<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreCardCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $text = $this->input('comment');

        if (! is_string($text)) {
            return;
        }

        $this->merge([
            'comment' => Str::of($text)->replace("\0", '')->trim()->limit(16000, '')->toString(),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'min:1', 'max:16000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Write a comment before posting.',
        ];
    }

    public function text(): string
    {
        return (string) $this->validated('comment');
    }
}
