<?php

namespace App\Services;

use App\Exceptions\TrelloException;
use Illuminate\Support\Facades\Cache;

class QaBoard
{
    public function __construct(
        private TrelloClient $trello,
        private SampleBoard $sample,
    ) {}

    /**
     * @return array{
     *     source: string,
     *     error: string|null,
     *     fetched_at: string|null,
     *     truncated: bool,
     *     scoped: bool,
     *     cards: list<array<string, mixed>>
     * }
     */
    public function snapshot(): array
    {
        if (! $this->trello->configured()) {
            return $this->sample->snapshot();
        }

        try {
            return Cache::remember(
                $this->snapshotKey(),
                $this->ttl(),
                fn (): array => $this->trello->fetchSnapshot(),
            );
        } catch (TrelloException $exception) {
            return $this->failure($exception->getMessage());
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function card(string $id): ?array
    {
        if (! $this->trello->configured()) {
            return $this->sample->find($id);
        }

        if (preg_match('/^[a-f0-9]{8,24}$/i', $id) !== 1) {
            return null;
        }

        $record = Cache::remember(
            $this->cardKey($id),
            $this->ttl(),
            function () use ($id): array {
                $card = $this->trello->fetchCard($id);

                return $card ?? ['missing' => true];
            },
        );

        if (($record['missing'] ?? false) === true) {
            return null;
        }

        return $record;
    }

    public function forget(): void
    {
        $key = 'trello-cards:generation:'.$this->credentialHash();
        $next = ((int) Cache::get($key, 1)) + 1;

        Cache::put($key, $next, now()->addDays(7));
    }

    /**
     * @return array{
     *     source: string,
     *     error: string,
     *     fetched_at: null,
     *     truncated: bool,
     *     scoped: bool,
     *     cards: list<empty>
     * }
     */
    private function failure(string $message): array
    {
        $boardId = config('services.trello.board_id');

        return [
            'source' => 'trello',
            'error' => $message,
            'fetched_at' => null,
            'truncated' => false,
            'scoped' => is_string($boardId) && $boardId !== '',
            'cards' => [],
        ];
    }

    private function snapshotKey(): string
    {
        return 'trello-cards:'.$this->generation().':'.$this->credentialHash();
    }

    private function cardKey(string $id): string
    {
        return $this->snapshotKey().':card:'.$id;
    }

    private function generation(): int
    {
        return (int) Cache::get('trello-cards:generation:'.$this->credentialHash(), 1);
    }

    private function credentialHash(): string
    {
        return hash('sha256', implode('|', [
            (string) config('services.trello.key'),
            (string) config('services.trello.token'),
            (string) config('services.trello.board_id'),
        ]));
    }

    private function ttl(): int
    {
        $seconds = (int) config('services.trello.cache_seconds', 180);

        return max(30, min($seconds, 3600));
    }
}
