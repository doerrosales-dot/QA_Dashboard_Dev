<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StoreLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:200'],
        ];
    }

    public function authenticate(): void
    {
        $expected = config('desk.password');

        if (! is_string($expected) || $expected === '') {
            throw ValidationException::withMessages([
                'password' => 'This desk is locked until a desk password is configured.',
            ]);
        }

        $provided = (string) $this->input('password', '');

        if ($this->matches($expected, $provided)) {
            return;
        }

        throw ValidationException::withMessages([
            'password' => 'That desk password is not correct.',
        ]);
    }

    protected function passedValidation(): void
    {
        $this->authenticate();
    }

    private function matches(string $expected, string $provided): bool
    {
        if (str_starts_with($expected, '$2y$') || str_starts_with($expected, '$2a$') || str_starts_with($expected, '$2b$')) {
            return Hash::check($provided, $expected);
        }

        return hash_equals($expected, $provided);
    }
}
