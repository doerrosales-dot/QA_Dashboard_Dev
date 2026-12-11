<?php

namespace Tests\Concerns;

trait BuildsTrelloCards
{
    protected function connectTrello(?string $boardId = 'aaaaaaaaaaaaaaaaaaaaaaaa'): void
    {
        config([
            'services.trello.key' => 'test-key',
            'services.trello.token' => 'super-secret-token',
            'services.trello.board_id' => $boardId,
            'services.trello.cache_seconds' => 180,
        ]);
    }

    /**
     * @param  list<array{name: string, color: string|null}>  $labels
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function trelloCard(string $id, string $name, array $labels, array $extra = []): array
    {
        return array_merge([
            'id' => $id,
            'name' => $name,
            'desc' => 'The button overlaps the save row.',
            'due' => '2026-12-20T02:00:00.000Z',
            'dueComplete' => false,
            'closed' => false,
            'url' => 'https://trello.com/c/'.$id.'/button',
            'dateLastActivity' => '2026-12-10T02:00:00.000Z',
            'idList' => '111111111111111111111111',
            'idBoard' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
            'idMembers' => ['222222222222222222222222'],
            'labels' => $labels,
            'badges' => [
                'comments' => 0,
                'attachments' => 0,
                'checkItems' => 0,
                'checkItemsChecked' => 0,
            ],
        ], $extra);
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return array<string, mixed>
     */
    protected function trelloBoard(array $cards): array
    {
        return [
            'id' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
            'name' => 'Release',
            'url' => 'https://trello.com/b/release/release',
            'lists' => [
                ['id' => '111111111111111111111111', 'name' => 'Triage'],
            ],
            'members' => [
                [
                    'id' => '222222222222222222222222',
                    'fullName' => 'QA',
                    'username' => 'qa',
                    'avatarUrl' => 'https://trello-members.s3.amazonaws.com/qa.png',
                ],
            ],
            'cards' => $cards,
        ];
    }
}
