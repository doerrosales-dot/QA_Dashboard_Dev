<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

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
            'pos' => 65535,
            'list' => [
                'id' => '111111111111111111111111',
                'name' => 'Triage',
            ],
            'board' => [
                'id' => 'aaaaaaaaaaaaaaaaaaaaaaaa',
                'name' => 'Release',
                'url' => 'https://trello.com/b/release/release',
            ],
            'labels' => $labels,
            'badges' => [
                'comments' => 0,
                'attachments' => 0,
                'checkItems' => 0,
                'checkItemsChecked' => 0,
            ],
        ], $extra);
    }

    protected function fakeCardPlacement(): void
    {
        Http::fake([
            'api.trello.com/1/boards/*/lists*' => Http::response([
                ['id' => '111111111111111111111111', 'name' => 'Triage', 'pos' => 1],
                ['id' => '333333333333333333333333', 'name' => 'Current Sprint', 'pos' => 2],
            ]),
            'api.trello.com/1/lists/*/cards*' => Http::response([
                ['id' => 'bbbbbbbbbbbbbbbbbbbbbbbb', 'pos' => 100],
                ['id' => 'eeeeeeeeeeeeeeeeeeeeeeee', 'pos' => 200],
            ]),
        ]);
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
                ['id' => '111111111111111111111111', 'name' => 'Triage', 'pos' => 1],
                ['id' => '333333333333333333333333', 'name' => 'Current Sprint', 'pos' => 2],
            ],
            'members' => [
                [
                    'id' => '222222222222222222222222',
                    'fullName' => 'QA',
                    'username' => 'qa',
                    'avatarUrl' => 'https://trello-members.s3.amazonaws.com/qa.png',
                ],
            ],
            'customFields' => [
                [
                    'id' => 'typefieldaaaaaaaaaaaaaaaa',
                    'name' => 'Type',
                    'type' => 'list',
                    'options' => [
                        [
                            'id' => 'typeoptmarketplacesaaaaaa',
                            'value' => ['text' => 'Marketplaces'],
                        ],
                        [
                            'id' => 'typeoptfrontendaaaaaaaaaa',
                            'value' => ['text' => 'PS & SWP: Frontend'],
                        ],
                        [
                            'id' => 'typeoptbackendaaaaaaaaaaa',
                            'value' => ['text' => 'PS & SWP: Back-end'],
                        ],
                        [
                            'id' => 'typeoptgogreenaaaaaaaaaa',
                            'value' => ['text' => 'GO Green'],
                        ],
                        [
                            'id' => 'typeoptbugsurgentaaaaaaaa',
                            'value' => ['text' => 'Bugs / Urgent'],
                        ],
                    ],
                ],
            ],
            'cards' => $cards,
        ];
    }

    /**
     * @param  list<array{name: string, color: string|null}>  $labels
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function trelloProjectCard(
        string $id,
        string $name,
        string $typeOptionId = 'typeoptbackendaaaaaaaaaaa',
        array $labels = [],
        array $extra = [],
    ): array {
        return $this->trelloCard($id, $name, $labels, array_merge([
            'customFieldItems' => [[
                'idCustomField' => 'typefieldaaaaaaaaaaaaaaaa',
                'idValue' => $typeOptionId,
            ]],
        ], $extra));
    }
}
