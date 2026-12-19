<?php

namespace App\Http\Requests;

use App\Models\QaAuditLog;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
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
            'email' => ['nullable', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
            'remember' => ['sometimes', 'boolean'],
            'actor_name' => ['nullable', 'string', 'max:100'],
            'actor_role' => ['nullable', 'string', Rule::in(QaAuditLog::ROLES)],
        ];
    }

    public function authenticate(): ?User
    {
        $email = $this->string('email')->toString();
        $password = (string) $this->input('password', '');

        if ($email !== '') {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null && Hash::check($password, $user->password)) {
                if ($user->isPending()) {
                    throw ValidationException::withMessages([
                        'email' => 'Your registration is waiting for QA Lead approval.',
                    ]);
                }

                if ($user->isRejected()) {
                    throw ValidationException::withMessages([
                        'email' => 'This registration was rejected. Contact a QA Lead for help.',
                    ]);
                }

                Auth::login($user, $this->boolean('remember'));

                return $user;
            }

            throw ValidationException::withMessages([
                'email' => 'Those operator credentials are not correct.',
            ]);
        }

        $expected = config('desk.password');

        if (! is_string($expected) || $expected === '') {
            throw ValidationException::withMessages([
                'password' => 'This desk is locked until a desk password or operator account is configured.',
            ]);
        }

        if (! $this->matches($expected, $password)) {
            throw ValidationException::withMessages([
                'password' => 'That desk password is not correct.',
            ]);
        }

        if (! filled($this->input('actor_name')) || ! filled($this->input('actor_role'))) {
            throw ValidationException::withMessages([
                'actor_name' => 'Enter your name and role when using the shared desk password.',
            ]);
        }

        return null;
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
