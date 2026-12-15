<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CardFilter
{
    public function __construct(
        public string $tag = 'all',
        public string $board = '',
        public string $list = '',
        public string $q = '',
        public string $sort = 'activity',
        public string $due = 'any',
        public string $period = 'day',
        public string $scope = 'bugs',
    ) {}

    public static function fromRequest(Request $request, string $scope = 'bugs'): self
    {
        $tag = $request->string('tag')->toString();
        $sort = $request->string('sort')->toString();
        $due = $request->string('due')->toString();
        $period = $request->string('period')->toString();
        $scope = in_array($scope, ['bugs', 'projects'], true) ? $scope : 'bugs';

        return new self(
            tag: $scope === 'bugs' && in_array($tag, ['bug', 'bugfix'], true) ? $tag : 'all',
            board: self::identifier($request->string('board')->toString()),
            list: self::identifier($request->string('list')->toString()),
            q: Str::of($request->string('q')->toString())->squish()->limit(120, '')->toString(),
            sort: in_array($sort, ['activity', 'due', 'name'], true) ? $sort : 'activity',
            due: in_array($due, ['overdue', 'upcoming', 'none', 'met'], true) ? $due : 'any',
            period: in_array($period, BugTrend::PERIODS, true) ? $period : 'day',
            scope: $scope,
        );
    }

    /**
     * @param  array<string, mixed>  $card
     */
    public static function isBugCard(array $card): bool
    {
        $kinds = $card['kinds'] ?? [];

        return in_array('bug', $kinds, true) || in_array('bugfix', $kinds, true);
    }

    /**
     * @param  array<string, mixed>  $card
     */
    public static function isBlockedCard(array $card): bool
    {
        return strcasecmp(trim((string) ($card['list_name'] ?? '')), 'Blocked') === 0;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    public static function isProjectCard(array $card): bool
    {
        if (self::isBugCard($card) || self::isBlockedCard($card)) {
            return false;
        }

        $projectType = $card['project_type'] ?? null;

        return is_string($projectType) && $projectType !== '';
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    public function query(array $overrides = []): array
    {
        $values = [
            'tag' => $overrides['tag'] ?? $this->tag,
            'board' => $overrides['board'] ?? $this->board,
            'list' => $overrides['list'] ?? $this->list,
            'q' => array_key_exists('q', $overrides) ? $overrides['q'] : $this->q,
            'sort' => $overrides['sort'] ?? $this->sort,
            'due' => $overrides['due'] ?? $this->due,
            'period' => $overrides['period'] ?? $this->period,
        ];

        return array_filter($values, function (string $value, string $key): bool {
            if ($value === '') {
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

            if ($key === 'period' && $value === 'day') {
                return false;
            }

            return true;
        }, ARRAY_FILTER_USE_BOTH);
    }

    public function isActive(): bool
    {
        return $this->query() !== [];
    }

    public function indexRoute(): string
    {
        return $this->scope === 'projects' ? 'projects.index' : 'cards.index';
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    public function scopeCards(array $cards): array
    {
        return array_values(array_filter(
            $cards,
            fn (array $card): bool => $this->matchesScope($card),
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array<string, mixed>>
     */
    public function apply(array $cards): array
    {
        $visible = array_values(array_filter(
            $cards,
            fn (array $card): bool => $this->matches($card),
        ));

        usort($visible, fn (array $left, array $right): int => $this->compare($left, $right));

        return $visible;
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return array{total: int, bugs: int, fixes: int, overdue: int, unassigned: int}
     */
    public function stats(array $cards): array
    {
        return [
            'total' => count($cards),
            'bugs' => count(array_filter($cards, fn (array $card): bool => in_array('bug', $card['kinds'], true))),
            'fixes' => count(array_filter($cards, fn (array $card): bool => in_array('bugfix', $card['kinds'], true))),
            'overdue' => count(array_filter($cards, fn (array $card): bool => $card['overdue'] === true)),
            'unassigned' => count(array_filter($cards, fn (array $card): bool => $card['members'] === [])),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $cards
     * @return list<array{id: string, name: string}>
     */
    public function options(array $cards, string $idKey, string $nameKey): array
    {
        $options = [];

        foreach ($cards as $card) {
            $id = (string) $card[$idKey];

            if ($id === '' || isset($options[$id])) {
                continue;
            }

            $options[$id] = [
                'id' => $id,
                'name' => (string) $card[$nameKey],
            ];
        }

        $options = array_values($options);

        usort($options, fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));

        return $options;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function matchesScope(array $card): bool
    {
        return $this->scope === 'projects'
            ? self::isProjectCard($card)
            : self::isBugCard($card);
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function matches(array $card): bool
    {
        if (! $this->matchesScope($card)) {
            return false;
        }

        if ($this->tag === 'bug' && ! in_array('bug', $card['kinds'], true)) {
            return false;
        }

        if ($this->tag === 'bugfix' && ! in_array('bugfix', $card['kinds'], true)) {
            return false;
        }

        if ($this->board !== '' && $card['board_id'] !== $this->board) {
            return false;
        }

        if ($this->list !== '' && $card['list_id'] !== $this->list) {
            return false;
        }

        if ($this->due === 'overdue' && $card['overdue'] !== true) {
            return false;
        }

        if ($this->due === 'upcoming' && ($card['due'] === null || $card['due_complete'] === true || $card['overdue'] === true)) {
            return false;
        }

        if ($this->due === 'none' && $card['due'] !== null) {
            return false;
        }

        if ($this->due === 'met' && $card['due_complete'] !== true) {
            return false;
        }

        if ($this->q !== '' && ! $this->matchesQuery($card)) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $card
     */
    private function matchesQuery(array $card): bool
    {
        $parts = [
            $card['name'],
            $card['description'],
            $card['board_name'],
            $card['list_name'],
            $card['project_type'] ?? '',
        ];

        foreach ($card['members'] as $member) {
            $parts[] = $member['name'];
        }

        foreach ($card['labels'] as $label) {
            $parts[] = $label['name'];
        }

        foreach ($card['comments'] as $comment) {
            $parts[] = $comment['text'];
        }

        return Str::contains(implode("\n", $parts), $this->q, ignoreCase: true);
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     */
    private function compare(array $left, array $right): int
    {
        if ($this->sort === 'name') {
            return strcasecmp((string) $left['name'], (string) $right['name'])
                ?: strcmp((string) $left['id'], (string) $right['id']);
        }

        if ($this->sort === 'due') {
            $leftDue = $left['due'] ?? null;
            $rightDue = $right['due'] ?? null;

            if ($leftDue === null && $rightDue === null) {
                return strcmp((string) $left['id'], (string) $right['id']);
            }

            if ($leftDue === null) {
                return 1;
            }

            if ($rightDue === null) {
                return -1;
            }

            return strcmp((string) $leftDue, (string) $rightDue)
                ?: strcmp((string) $left['id'], (string) $right['id']);
        }

        return strcmp((string) ($right['last_activity'] ?? ''), (string) ($left['last_activity'] ?? ''))
            ?: strcmp((string) $left['id'], (string) $right['id']);
    }

    private static function identifier(string $value): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) !== 1) {
            return '';
        }

        return $value;
    }
}
