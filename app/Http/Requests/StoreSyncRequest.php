<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSyncRequest extends FormRequest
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
            'return' => ['nullable', 'in:cards,projects'],
            'tag' => ['nullable', 'in:all,bug,bugfix'],
            'board' => ['nullable', 'regex:/^[A-Za-z0-9_-]{1,64}$/'],
            'list' => ['nullable', 'regex:/^[A-Za-z0-9_-]{1,64}$/'],
            'q' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'in:activity,due,name'],
            'due' => ['nullable', 'in:any,overdue,upcoming,none,met'],
            'card' => ['nullable', 'regex:/^[A-Za-z0-9_-]{1,64}$/'],
        ];
    }

    public function nextUrl(): string
    {
        $validated = $this->validated();
        $returnTo = ($validated['return'] ?? 'cards') === 'projects' ? 'projects' : 'cards';

        $query = array_filter([
            'tag' => $validated['tag'] ?? null,
            'board' => $validated['board'] ?? null,
            'list' => $validated['list'] ?? null,
            'q' => $validated['q'] ?? null,
            'sort' => $validated['sort'] ?? null,
            'due' => $validated['due'] ?? null,
        ], function (mixed $value, string $key): bool {
            if (! is_string($value) || $value === '') {
                return false;
            }

            if ($key === 'tag' && $value === 'all') {
                return false;
            }

            if ($key === 'sort' && $value === 'activity') {
                return false;
            }

            if ($key === 'due' && $value === 'any') {
                return false;
            }

            return true;
        }, ARRAY_FILTER_USE_BOTH);

        $card = $validated['card'] ?? null;

        if (is_string($card) && $card !== '') {
            if ($returnTo === 'projects') {
                $query['from'] = 'projects';
            }

            return route('cards.show', ['card' => $card] + $query, false);
        }

        return route(
            $returnTo === 'projects' ? 'projects.index' : 'cards.index',
            $query,
            false,
        );
    }
}
