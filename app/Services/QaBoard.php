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
     *     needs_board: bool,
     *     board_name: string|null,
     *     board_url: string|null,
     *     cards: list<array<string, mixed>>
     * }
     */
    public function snapshot(): array
    {
        if (! $this->trello->configured()) {
            return $this->sample->snapshot();
        }

        if ($this->trello->boardId() === null) {
            return $this->missingBoard();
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

        if (! $this->snapshotContainsCard($id)) {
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

    public function addComment(string $id, string $text): void
    {
        if (! $this->trello->configured()) {
            throw new TrelloException('Add a Trello API key and token before posting a comment.');
        }

        $this->trello->addComment($id, $text);
        $this->forget();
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
     *     needs_board: bool,
     *     board_name: null,
     *     board_url: null,
     *     cards: list<empty>
     * }
     */
    private function failure(string $message): array
    {
        return [
            'source' => 'trello',
            'error' => $message,
            'fetched_at' => null,
            'truncated' => false,
            'scoped' => true,
            'needs_board' => false,
            'board_name' => null,
            'board_url' => null,
            'board_lists' => [],
            'cards' => [],
        ];
    }

    /**
     * @return array{
     *     source: string,
     *     error: null,
     *     fetched_at: null,
     *     truncated: bool,
     *     scoped: bool,
     *     needs_board: bool,
     *     board_name: null,
     *     board_url: null,
     *     board_lists: list<empty>,
     *     cards: list<empty>
     * }
     */
    private function missingBoard(): array
    {
        return [
            'source' => 'trello',
            'error' => null,
            'fetched_at' => null,
            'truncated' => false,
            'scoped' => false,
            'needs_board' => true,
            'board_name' => null,
            'board_url' => null,
            'board_lists' => [],
            'cards' => [],
        ];
    }

    private function snapshotContainsCard(string $id): bool
    {
        $needle = strtolower($id);

        foreach ($this->snapshot()['cards'] as $card) {
            if (! is_array($card)) {
                continue;
            }

            $cardId = strtolower((string) ($card['id'] ?? ''));

            if ($cardId !== '' && hash_equals($cardId, $needle)) {
                return true;
            }
        }

        return false;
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
            (string) $this->trello->boardId(),
        ]));
    }

    private function ttl(): int
    {
        $seconds = (int) config('services.trello.cache_seconds', 180);

        return max(30, min($seconds, 3600));
    }
}
