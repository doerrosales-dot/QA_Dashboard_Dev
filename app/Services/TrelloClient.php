<?php

namespace App\Services;

use App\CardKind;
use App\Exceptions\TrelloException;
use App\ProjectType;
use App\Support\CardCreatedAt;
use App\Support\CardMarkdown;
use App\Support\SafeUrl;
use App\Support\TrelloBoardRef;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class TrelloClient
{
    private const CARD_FIELDS = 'name,desc,due,dueComplete,labels,url,shortUrl,dateLastActivity,idList,idBoard,idMembers,badges,closed,pos';

    public function configured(): bool
    {
        return $this->credential('key') !== null && $this->credential('token') !== null;
    }

    /**
     * @return array{
     *     source: string,
     *     error: null,
     *     fetched_at: string,
     *     truncated: bool,
     *     scoped: bool,
     *     needs_board: bool,
     *     board_name: string|null,
     *     board_url: string|null,
     *     cards: list<array<string, mixed>>
     * }
     */
    public function fetchSnapshot(): array
    {
        $boardId = $this->boardId();

        if ($boardId === null) {
            throw new TrelloException('Set TRELLO_BOARD_ID before loading cards.');
        }

        $payload = $this->request('boards/'.$boardId, [
            'fields' => 'name,url',
            'lists' => 'open',
            'list_fields' => 'name,pos',
            'members' => 'all',
            'member_fields' => 'fullName,username,avatarUrl',
            'cards' => 'open',
            'card_fields' => self::CARD_FIELDS,
            'card_attachments' => 'true',
            'card_attachment_fields' => 'name,url',
            'card_checklists' => 'all',
            'customFields' => 'true',
            'card_customFieldItems' => 'true',
        ]);

        $boardLists = $this->orderedLists($payload['lists'] ?? []);
        $positions = $this->listPositions($payload['cards'] ?? []);
        $customFields = $this->customFieldIndex($payload['customFields'] ?? []);
        $snapshot = $this->snapshot($this->cardsFromBoard($payload, $boardLists, $positions, $customFields), true);
        $name = trim((string) ($payload['name'] ?? ''));
        $snapshot['board_name'] = $name !== '' ? $name : 'Trello board';
        $snapshot['board_url'] = SafeUrl::trelloCard(is_string($payload['url'] ?? null) ? $payload['url'] : null);
        $snapshot['board_lists'] = $boardLists;

        return $snapshot;
    }

    public function addComment(string $id, string $text): void
    {
        if (! $this->configured()) {
            throw new TrelloException('Add a Trello API key and token before posting a comment.');
        }

        if (preg_match('/^[a-f0-9]{8,24}$/i', $id) !== 1) {
            throw new TrelloException('Comments can only be posted on live Trello cards.');
        }

        $card = $this->fetchCard($id);

        if ($card === null) {
            throw new TrelloException('That card is not on this desk.');
        }

        $query = [
            'key' => $this->credential('key'),
            'token' => $this->credential('token'),
            'text' => $text,
        ];

        try {
            $response = Http::baseUrl('https://api.trello.com/1')
                ->connectTimeout(3)
                ->timeout(8)
                ->withOptions(['allow_redirects' => false])
                ->acceptJson()
                ->asForm()
                ->post('cards/'.$id.'/actions/comments', $query);
        } catch (ConnectionException|RequestException) {
            throw new TrelloException('Trello did not accept the comment. Try again in a moment.');
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new TrelloException('Trello rejected this token for comments. The token needs write access to the board.');
        }

        $this->decode($response);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchCard(string $id): ?array
    {
        if (preg_match('/^[a-f0-9]{8,24}$/i', $id) !== 1) {
            return null;
        }

        $target = $this->canonicalBoardId();

        if ($target === null) {
            return null;
        }

        $payload = $this->request('cards/'.$id, [
            'fields' => self::CARD_FIELDS,
            'checklists' => 'all',
            'attachments' => 'true',
            'attachment_fields' => 'name,url',
            'members' => 'true',
            'member_fields' => 'fullName,username,avatarUrl',
            'list' => 'true',
            'board' => 'true',
            'board_fields' => 'name,url',
            'actions' => 'commentCard',
            'action_memberCreator_fields' => 'fullName,username',
            'action_limit' => '20',
            'customFieldItems' => 'true',
        ]);

        $boardId = strtolower((string) ($payload['idBoard'] ?? ''));

        if ($boardId === '' || $boardId !== $target) {
            return null;
        }

        $customFields = [];

        if (preg_match('/^[a-f0-9]{8,24}$/i', $boardId) === 1) {
            $customFields = $this->customFieldIndex(
                $this->request('boards/'.$boardId.'/customFields', []),
            );
        }

        $card = $this->normalize($payload, null, null, [], $customFields);

        if ($card === null) {
            return null;
        }

        return $this->withListPlacement($card);
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return array{
     *     source: string,
     *     error: null,
     *     fetched_at: string,
     *     truncated: bool,
     *     scoped: bool,
     *     needs_board: bool,
     *     board_name: string|null,
     *     board_url: string|null,
     *     board_lists: list<array{id: string, name: string}>,
     *     cards: list<array<string, mixed>>
     * }
     */
    private function snapshot(array $cards, bool $scoped): array
    {
        usort($cards, function (array $left, array $right): int {
            return strcmp((string) $right['last_activity'], (string) $left['last_activity'])
                ?: strcmp((string) $left['id'], (string) $right['id']);
        });

        return [
            'source' => 'trello',
            'error' => null,
            'fetched_at' => now()->toIso8601String(),
            'truncated' => false,
            'scoped' => $scoped,
            'needs_board' => false,
            'board_name' => null,
            'board_url' => null,
            'board_lists' => [],
            'cards' => $cards,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array{id: string, name: string}>  $boardLists
     * @param  array<string, array{index: int, total: int}>  $positions
     * @param  array<string, array{name: string, options: array<string, string>}>  $customFields
     * @return list<array<string, mixed>>
     */
    private function cardsFromBoard(array $payload, array $boardLists, array $positions, array $customFields = []): array
    {
        $lists = [];

        foreach ($payload['lists'] ?? [] as $list) {
            if (is_array($list) && isset($list['id'])) {
                $lists[(string) $list['id']] = $list;
            }
        }

        $members = [];

        foreach ($payload['members'] ?? [] as $member) {
            if (is_array($member) && isset($member['id'])) {
                $members[(string) $member['id']] = $member;
            }
        }

        $cards = [];

        foreach ($payload['cards'] ?? [] as $card) {
            if (! is_array($card)) {
                continue;
            }

            $list = $lists[(string) ($card['idList'] ?? '')] ?? null;
            $normalized = $this->normalize(
                $card,
                $payload,
                is_array($list) ? $list : null,
                $members,
                $customFields,
            );

            if ($normalized === null) {
                continue;
            }

            $placement = $positions[$normalized['id']] ?? ['index' => 0, 'total' => 0];
            $normalized['list_index'] = $placement['index'];
            $normalized['list_total'] = $placement['total'];
            $normalized['board_lists'] = $boardLists;
            $cards[] = $normalized;
        }

        return $cards;
    }

    /**
     * @return array<string, array{name: string, options: array<string, string>}>
     */
    private function customFieldIndex(mixed $fields): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $index = [];

        foreach ($fields as $field) {
            if (! is_array($field) || ! isset($field['id'])) {
                continue;
            }

            $options = [];

            foreach ($field['options'] ?? [] as $option) {
                if (! is_array($option) || ! isset($option['id'])) {
                    continue;
                }

                $text = trim((string) ($option['value']['text'] ?? $option['text'] ?? ''));

                if ($text === '') {
                    continue;
                }

                $options[(string) $option['id']] = $text;
            }

            $index[(string) $field['id']] = [
                'name' => trim((string) ($field['name'] ?? '')),
                'options' => $options,
            ];
        }

        return $index;
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array<string, mixed>
     */
    private function withListPlacement(array $card): array
    {
        $listId = (string) ($card['list_id'] ?? '');
        $boardId = (string) ($card['board_id'] ?? '');

        $boardLists = [];
        $positions = [];

        if (preg_match('/^[a-f0-9]{8,24}$/i', $boardId) === 1) {
            $listsPayload = $this->request('boards/'.$boardId.'/lists', [
                'fields' => 'name,pos',
                'filter' => 'open',
            ]);
            $boardLists = $this->orderedLists($listsPayload);
        }

        if (preg_match('/^[a-f0-9]{8,24}$/i', $listId) === 1) {
            $listCards = $this->request('lists/'.$listId.'/cards', [
                'fields' => 'id,pos',
                'filter' => 'open',
            ]);
            $positions = $this->listPositions($listCards, $listId);
        }

        $placement = $positions[$card['id']] ?? ['index' => 0, 'total' => 0];
        $card['list_index'] = $placement['index'];
        $card['list_total'] = $placement['total'];
        $card['board_lists'] = $boardLists;

        return $card;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function orderedLists(mixed $lists): array
    {
        if (! is_array($lists)) {
            return [];
        }

        $rows = [];

        foreach ($lists as $list) {
            if (! is_array($list) || ! isset($list['id'])) {
                continue;
            }

            $name = trim((string) ($list['name'] ?? ''));

            $rows[] = [
                'id' => (string) $list['id'],
                'name' => $name !== '' ? $name : 'List',
                'pos' => is_numeric($list['pos'] ?? null) ? (float) $list['pos'] : 0.0,
            ];
        }

        usort($rows, function (array $left, array $right): int {
            return $left['pos'] <=> $right['pos']
                ?: strcmp($left['id'], $right['id']);
        });

        return array_map(fn (array $list): array => [
            'id' => $list['id'],
            'name' => $list['name'],
        ], $rows);
    }

    /**
     * @return array<string, array{index: int, total: int}>
     */
    private function listPositions(mixed $cards, ?string $forcedListId = null): array
    {
        if (! is_array($cards)) {
            return [];
        }

        $grouped = [];

        foreach ($cards as $card) {
            if (! is_array($card) || ($card['closed'] ?? false) === true) {
                continue;
            }

            $id = (string) ($card['id'] ?? '');

            if (preg_match('/^[a-f0-9]{8,24}$/i', $id) !== 1) {
                continue;
            }

            $listId = $forcedListId ?? (string) ($card['idList'] ?? '');

            if ($listId === '') {
                continue;
            }

            $grouped[$listId][] = [
                'id' => $id,
                'pos' => is_numeric($card['pos'] ?? null) ? (float) $card['pos'] : 0.0,
            ];
        }

        $positions = [];

        foreach ($grouped as $rows) {
            usort($rows, function (array $left, array $right): int {
                return $left['pos'] <=> $right['pos']
                    ?: strcmp($left['id'], $right['id']);
            });

            $total = count($rows);

            foreach ($rows as $index => $row) {
                $positions[$row['id']] = [
                    'index' => $index + 1,
                    'total' => $total,
                ];
            }
        }

        return $positions;
    }

    /**
     * @param  array<string, mixed>  $card
     * @param  array<string, mixed>|null  $board
     * @param  array<string, mixed>|null  $list
     * @param  array<string, array<string, mixed>>  $membersById
     * @param  array<string, array{name: string, options: array<string, string>}>  $customFields
     * @return array<string, mixed>|null
     */
    private function normalize(
        array $card,
        ?array $board = null,
        ?array $list = null,
        array $membersById = [],
        array $customFields = [],
    ): ?array {
        $id = (string) ($card['id'] ?? '');

        if (preg_match('/^[a-f0-9]{8,24}$/i', $id) !== 1 || ($card['closed'] ?? false) === true) {
            return null;
        }

        $labels = [];
        $kinds = [];

        foreach ($card['labels'] ?? [] as $label) {
            if (! is_array($label)) {
                continue;
            }

            $name = trim((string) ($label['name'] ?? ''));
            $kind = CardKind::fromLabel($name);

            if ($name === '') {
                continue;
            }

            if ($kind !== null) {
                $kinds[$kind->value] = $kind->value;
            }

            $labels[] = [
                'name' => $name,
                'kind' => $kind?->value,
                'color' => is_string($label['color'] ?? null) ? $label['color'] : null,
            ];
        }

        $projectType = $this->resolveProjectType($card, $customFields);

        if ($kinds === [] && $projectType === null) {
            return null;
        }

        $boardData = is_array($card['board'] ?? null) ? $card['board'] : $board;
        $listData = is_array($card['list'] ?? null) ? $card['list'] : $list;
        $description = (string) ($card['desc'] ?? '');
        $due = is_string($card['due'] ?? null) && $card['due'] !== '' ? $card['due'] : null;
        $dueComplete = (bool) ($card['dueComplete'] ?? false);
        $checklists = $this->checklists($card);
        $comments = $this->comments($card);
        $checklistDone = $checklists['done'] > 0 || $checklists['total'] > 0
            ? $checklists['done']
            : (int) ($card['badges']['checkItemsChecked'] ?? 0);
        $checklistTotal = $checklists['total'] > 0
            ? $checklists['total']
            : (int) ($card['badges']['checkItems'] ?? 0);

        return [
            'id' => $id,
            'name' => trim((string) ($card['name'] ?? 'Untitled card')),
            'description' => $description,
            'excerpt' => CardMarkdown::excerpt($description),
            'html' => CardMarkdown::toHtml($description),
            'url' => SafeUrl::trelloCard(is_string($card['url'] ?? null) ? $card['url'] : null),
            'board_id' => (string) ($boardData['id'] ?? $card['idBoard'] ?? ''),
            'board_name' => trim((string) ($boardData['name'] ?? 'Trello board')),
            'list_id' => (string) ($listData['id'] ?? $card['idList'] ?? ''),
            'list_name' => trim((string) ($listData['name'] ?? 'List')),
            'list_index' => 0,
            'list_total' => 0,
            'board_lists' => [],
            'kinds' => array_values($kinds),
            'project_type' => $projectType,
            'labels' => $labels,
            'due' => $due,
            'due_complete' => $dueComplete,
            'overdue' => $due !== null && ! $dueComplete && Carbon::parse($due)->isPast(),
            'members' => $this->members($card, $membersById),
            'attachments' => $this->attachments($card),
            'checklists' => $checklists['lists'],
            'comments' => $comments,
            'comment_count' => max(count($comments), (int) ($card['badges']['comments'] ?? 0)),
            'created_at' => CardCreatedAt::fromTrelloId($id)?->toIso8601String()
                ?? (is_string($card['dateLastActivity'] ?? null) ? $card['dateLastActivity'] : null),
            'last_activity' => is_string($card['dateLastActivity'] ?? null) ? $card['dateLastActivity'] : null,
            'checklist_done' => $checklistDone,
            'checklist_total' => $checklistTotal,
        ];
    }

    /**
     * @param  array<string, mixed>  $card
     * @param  array<string, array{name: string, options: array<string, string>}>  $customFields
     */
    private function resolveProjectType(array $card, array $customFields): ?string
    {
        $direct = $card['project_type'] ?? null;

        if (is_string($direct) && ProjectType::tryFromLabel($direct) !== null) {
            return ProjectType::tryFromLabel($direct)?->value;
        }

        foreach ($card['customFieldItems'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $fieldId = (string) ($item['idCustomField'] ?? '');
            $field = $customFields[$fieldId] ?? null;

            if ($field === null || strcasecmp($field['name'], 'Type') !== 0) {
                continue;
            }

            $optionId = is_string($item['idValue'] ?? null) ? $item['idValue'] : '';
            $text = $optionId !== ''
                ? ($field['options'][$optionId] ?? '')
                : trim((string) ($item['value']['text'] ?? ''));

            $matched = ProjectType::tryFromLabel($text);

            if ($matched !== null) {
                return $matched->value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $card
     * @param  array<string, array<string, mixed>>  $membersById
     * @return list<array{name: string, username: string, avatar: string|null}>
     */
    private function members(array $card, array $membersById): array
    {
        $records = [];
        $embedded = $card['members'] ?? null;

        if (is_array($embedded)) {
            foreach ($embedded as $member) {
                if (is_array($member)) {
                    $records[] = $this->member($member);
                }
            }
        } else {
            foreach ($card['idMembers'] ?? [] as $memberId) {
                $member = $membersById[(string) $memberId] ?? null;

                if (is_array($member)) {
                    $records[] = $this->member($member);
                }
            }
        }

        return array_values(array_filter($records, fn (array $member): bool => $member['name'] !== ''));
    }

    /**
     * @param  array<string, mixed>  $member
     * @return array{name: string, username: string, avatar: string|null}
     */
    private function member(array $member): array
    {
        return [
            'name' => trim((string) ($member['fullName'] ?? $member['username'] ?? '')),
            'username' => trim((string) ($member['username'] ?? '')),
            'avatar' => SafeUrl::https(is_string($member['avatarUrl'] ?? null) ? $member['avatarUrl'] : null),
        ];
    }

    /**
     * @param  array<string, mixed>  $card
     * @return list<array{name: string, url: string}>
     */
    private function attachments(array $card): array
    {
        $attachments = [];

        foreach ($card['attachments'] ?? [] as $attachment) {
            if (! is_array($attachment)) {
                continue;
            }

            $url = SafeUrl::https(is_string($attachment['url'] ?? null) ? $attachment['url'] : null);

            if ($url === null) {
                continue;
            }

            $attachments[] = [
                'name' => trim((string) ($attachment['name'] ?? 'Attachment')),
                'url' => $url,
            ];
        }

        return array_slice($attachments, 0, 20);
    }

    /**
     * @param  array<string, mixed>  $card
     * @return array{done: int, total: int, lists: list<array{name: string, items: list<array{name: string, complete: bool}>}>}
     */
    private function checklists(array $card): array
    {
        $lists = [];
        $done = 0;
        $total = 0;

        foreach ($card['checklists'] ?? [] as $checklist) {
            if (! is_array($checklist)) {
                continue;
            }

            $items = [];

            foreach ($checklist['checkItems'] ?? [] as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $complete = ($item['state'] ?? '') === 'complete';
                $items[] = [
                    'name' => trim((string) ($item['name'] ?? '')),
                    'complete' => $complete,
                ];
                $total++;

                if ($complete) {
                    $done++;
                }
            }

            $lists[] = [
                'name' => trim((string) ($checklist['name'] ?? 'Checklist')),
                'items' => $items,
            ];
        }

        return [
            'done' => $done,
            'total' => $total,
            'lists' => $lists,
        ];
    }

    /**
     * @param  array<string, mixed>  $card
     * @return list<array{author: string, text: string, at: string|null}>
     */
    private function comments(array $card): array
    {
        $comments = [];

        foreach ($card['actions'] ?? [] as $action) {
            if (! is_array($action) || ($action['type'] ?? '') !== 'commentCard') {
                continue;
            }

            $text = trim((string) ($action['data']['text'] ?? ''));

            if ($text === '') {
                continue;
            }

            $author = $action['memberCreator']['fullName'] ?? $action['memberCreator']['username'] ?? 'Trello member';

            $comments[] = [
                'author' => trim((string) $author),
                'text' => $text,
                'at' => is_string($action['date'] ?? null) ? $action['date'] : null,
            ];
        }

        return array_slice($comments, 0, 20);
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $path, array $query): array
    {
        $query['key'] = $this->credential('key');
        $query['token'] = $this->credential('token');

        try {
            $response = Http::baseUrl('https://api.trello.com/1')
                ->connectTimeout(3)
                ->timeout(8)
                ->retry(2, 100, function (Throwable $exception): bool {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && ($exception->response->serverError() || $exception->response->status() === 429));
                }, throw: false)
                ->withOptions(['allow_redirects' => false])
                ->acceptJson()
                ->get($path, $query);
        } catch (ConnectionException|RequestException) {
            throw new TrelloException('Trello did not respond. Try again in a moment.');
        }

        return $this->decode($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->status() === 401 || $response->status() === 403) {
            throw new TrelloException('Trello rejected the API key or token. The token needs read access to the boards on this desk.');
        }

        if ($response->status() === 404) {
            throw new TrelloException('Trello could not find that board or card for this token.');
        }

        if (! $response->successful()) {
            throw new TrelloException('Trello returned HTTP '.$response->status().'.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new TrelloException('Trello returned a response this dashboard could not read.');
        }

        return $payload;
    }

    public function boardId(): ?string
    {
        $boardId = config('services.trello.board_id');

        if (! is_string($boardId) || $boardId === '') {
            return null;
        }

        if (! TrelloBoardRef::isId($boardId)) {
            throw new TrelloException('That board link is not a Trello board.');
        }

        return $boardId;
    }

    private function canonicalBoardId(): ?string
    {
        $boardId = $this->boardId();

        if ($boardId === null) {
            return null;
        }

        if (preg_match('/^[a-f0-9]{24}$/i', $boardId) === 1) {
            return strtolower($boardId);
        }

        $payload = $this->request('boards/'.$boardId, ['fields' => 'id']);
        $id = strtolower((string) ($payload['id'] ?? ''));

        if (preg_match('/^[a-f0-9]{24}$/', $id) !== 1) {
            throw new TrelloException('Trello could not find that board for this token.');
        }

        return $id;
    }

    private function credential(string $name): ?string
    {
        $value = config('services.trello.'.$name);

        if ((! is_string($value) || $value === '') && $name === 'key') {
            $value = $_ENV['TRELLO_API_KEY'] ?? $_SERVER['TRELLO_API_KEY'] ?? getenv('TRELLO_API_KEY') ?: null;
        }

        if ((! is_string($value) || $value === '') && $name === 'token') {
            $value = $_ENV['TRELLO_TOKEN'] ?? $_SERVER['TRELLO_TOKEN'] ?? getenv('TRELLO_TOKEN') ?: null;
        }

        if ((! is_string($value) || $value === '') && $name === 'board_id') {
            $value = $_ENV['TRELLO_BOARD_ID'] ?? $_SERVER['TRELLO_BOARD_ID'] ?? getenv('TRELLO_BOARD_ID') ?: null;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
