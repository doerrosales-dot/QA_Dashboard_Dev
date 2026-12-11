<?php

namespace App\Http\Requests;

use App\Support\TrelloBoardRef;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreBoardRequest extends FormRequest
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
            'board' => ['required', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'board.required' => 'Paste a Trello board link.',
        ];
    }

    public function boardId(): string
    {
        $boardId = TrelloBoardRef::parse((string) $this->validated('board'));

        if ($boardId === null) {
            throw ValidationException::withMessages([
                'board' => 'Paste a Trello board link, such as https://trello.com/b/abcdefgh/board-name.',
            ])->redirectTo(route('cards.index', absolute: false));
        }

        return $boardId;
    }

    protected function getRedirectUrl(): string
    {
        return route('cards.index', absolute: false);
    }
}
