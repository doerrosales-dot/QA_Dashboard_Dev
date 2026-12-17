<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\DeskActor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return DeskActor::canManageUsers();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $operator */
        $operator = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($operator->id),
            ],
            'role' => ['required', 'string', Rule::in(array_keys(User::roleOptions()))],
            'password' => ['nullable', 'string', 'confirmed', 'min:8'],
        ];
    }
}
