<?php

namespace App\Services;

use App\Support\CardMarkdown;
use Illuminate\Support\Carbon;

class SampleBoard
{
    /**
     * @return array{
     *     source: string,
     *     error: null,
     *     fetched_at: null,
     *     truncated: bool,
     *     scoped: bool,
     *     needs_board: bool,
     *     board_name: string,
     *     board_url: null,
     *     cards: list<array<string, mixed>>
     * }
     */
    public function snapshot(): array
    {
        return [
            'source' => 'sample',
            'error' => null,
            'fetched_at' => null,
            'truncated' => false,
            'scoped' => true,
            'needs_board' => false,
            'board_name' => 'Northline QA (sample)',
            'board_url' => null,
            'board_lists' => $this->boardLists(),
            'cards' => $this->cards(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(string $id): ?array
    {
        foreach ($this->cards() as $card) {
            if ($card['id'] === $id) {
                return $card;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    private function boardLists(): array
    {
        return [
            ['id' => 'sample-triage', 'name' => 'Triage'],
            ['id' => 'sample-progress', 'name' => 'In progress'],
            ['id' => 'sample-qa', 'name' => 'Ready for QA'],
            ['id' => 'sample-verified', 'name' => 'Verified'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function cards(): array
    {
        $cards = [
            $this->card(
                id: 'sample-map-pin',
                name: 'Map pin lands on the previous job',
                kind: 'bug',
                listId: 'sample-triage',
                listName: 'Triage',
                due: now()->subDay()->toIso8601String(),
                members: [
                    ['name' => 'QA', 'username' => 'qa', 'avatar' => null],
                    ['name' => 'Mobile', 'username' => 'mobile', 'avatar' => null],
                ],
                description: <<<'MD'
## What happened

After a tech marks a visit complete, the map pin stays on the previous site instead of the next stop.

## Steps

1. Open the run for van 14.
2. Complete the Harbor Street visit.
3. Return to the map.

The pin should move to the next stop. It stays on Harbor Street until the app is force-quit.

Reproduced on the Android beta, build `2026.12.4`.
MD,
                checklists: [[
                    'name' => 'Repro',
                    'items' => [
                        ['name' => 'Open van 14', 'complete' => true],
                        ['name' => 'Complete the Harbor Street visit', 'complete' => true],
                        ['name' => 'Confirm the pin moves to the next stop', 'complete' => false],
                    ],
                ]],
                comments: [[
                    'author' => 'QA',
                    'text' => 'Seen on two vans this morning. The pin only refreshes after a cold start.',
                    'at' => now()->subHours(3)->toIso8601String(),
                ]],
                activity: now()->subHours(2)->toIso8601String(),
                createdAt: now('Asia/Shanghai')->subHours(6)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-invoice-tax',
                name: 'Revised invoices double the tax line',
                kind: 'bug',
                listId: 'sample-progress',
                listName: 'In progress',
                due: now()->addDays(3)->toIso8601String(),
                members: [
                    ['name' => 'Backend', 'username' => 'backend', 'avatar' => null],
                ],
                description: <<<'MD'
Editing a sent invoice and saving again writes a second tax line for the same rate.

The customer total is high by exactly one tax amount. Voiding the invoice does not remove the extra line from the PDF.
MD,
                checklists: [[
                    'name' => 'Fix',
                    'items' => [
                        ['name' => 'Replace tax rows instead of appending them', 'complete' => true],
                        ['name' => 'Regenerate the PDF after save', 'complete' => false],
                    ],
                ]],
                activity: now()->subHours(5)->toIso8601String(),
                labels: ['Billing'],
                createdAt: now('Asia/Shanghai')->subDays(2)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-offline-sync',
                name: 'Offline visits upload twice after reconnect',
                kind: 'bug',
                listId: 'sample-qa',
                listName: 'Ready for QA',
                due: now()->addDays(1)->toIso8601String(),
                members: [
                    ['name' => 'Mobile', 'username' => 'mobile', 'avatar' => null],
                    ['name' => 'QA', 'username' => 'qa', 'avatar' => null],
                ],
                description: <<<'MD'
A visit captured with no signal is posted again when the device reconnects, so the office sees two identical completions.

The second post uses the same client id. The server should treat that id as already stored.
MD,
                checklists: [[
                    'name' => 'QA pass',
                    'items' => [
                        ['name' => 'Airplane mode during one visit', 'complete' => true],
                        ['name' => 'Reconnect and count office records', 'complete' => true],
                        ['name' => 'Repeat on a flaky network', 'complete' => false],
                    ],
                ]],
                activity: now()->subHour()->toIso8601String(),
                createdAt: now('Asia/Shanghai')->subDays(5)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-safari-sso',
                name: 'Safari SSO returns to the login screen',
                kind: 'bug',
                listId: 'sample-triage',
                listName: 'Triage',
                members: [],
                description: <<<'MD'
On Safari 18, signing in with the company identity provider returns the dispatcher to the login screen with no error.

Chrome on the same Mac completes the round trip. The Safari network log shows the callback, then an immediate redirect back to `/login`.
MD,
                activity: now()->subHours(8)->toIso8601String(),
                createdAt: now('Asia/Shanghai')->subDays(12)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-week-picker',
                name: 'Week picker highlights the wrong Monday',
                kind: 'bug',
                listId: 'sample-verified',
                listName: 'Verified',
                due: now()->subDays(2)->toIso8601String(),
                dueComplete: true,
                members: [
                    ['name' => 'Design', 'username' => 'design', 'avatar' => null],
                ],
                description: <<<'MD'
The week control labeled the selected range one week early for dispatchers in a positive UTC offset.

Verified on the scheduling board after the date helper started from the China calendar day instead of UTC midnight.
MD,
                activity: now()->subDays(1)->toIso8601String(),
                createdAt: now('Asia/Shanghai')->subDays(45)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-photo-compress',
                name: 'Compress site photos before upload',
                kind: 'bugfix',
                listId: 'sample-progress',
                listName: 'In progress',
                due: now()->addDays(4)->toIso8601String(),
                members: [
                    ['name' => 'Mobile', 'username' => 'mobile', 'avatar' => null],
                ],
                description: <<<'MD'
Full-size site photos stall the visit upload on a weak connection.

Resize the longest edge to 2000 pixels and encode as JPEG before the photo joins the outbox. Keep the original only if the tech marks the shot as a close-up of a serial plate.
MD,
                checklists: [[
                    'name' => 'Change',
                    'items' => [
                        ['name' => 'Resize before the outbox write', 'complete' => true],
                        ['name' => 'Skip resize for serial-plate shots', 'complete' => false],
                        ['name' => 'Compare upload time on a 3G throttle', 'complete' => false],
                    ],
                ]],
                activity: now()->subMinutes(40)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-empty-van',
                name: 'Skip crew assignment when the van is empty',
                kind: 'bugfix',
                listId: 'sample-qa',
                listName: 'Ready for QA',
                members: [
                    ['name' => 'Backend', 'username' => 'backend', 'avatar' => null],
                ],
                description: <<<'MD'
Assigning a route to a van with no crew used to throw and leave the route half-saved.

The fix stores the route, leaves crew empty, and shows "Unassigned crew" on the dispatch card instead of an error page.
MD,
                attachments: [[
                    'name' => 'Dispatch card after the fix',
                    'url' => 'https://example.com/northline/unassigned-crew',
                ]],
                activity: now()->subHours(6)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-retry-banner',
                name: 'Retry banner when the route service times out',
                kind: 'bugfix',
                listId: 'sample-verified',
                listName: 'Verified',
                due: now()->subHours(12)->toIso8601String(),
                dueComplete: true,
                members: [
                    ['name' => 'QA', 'username' => 'qa', 'avatar' => null],
                ],
                description: <<<'MD'
Dispatchers were staring at a blank schedule when the route service timed out.

The board now keeps the last successful schedule on screen and shows a banner with the time of that copy plus a retry action.
MD,
                activity: now()->subHours(10)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-freight-matrix',
                name: 'Publish the freight matrix for Q1 lanes',
                kind: null,
                listId: 'sample-progress',
                listName: 'In progress',
                due: now()->addDays(5)->toIso8601String(),
                members: [
                    ['name' => 'Ops', 'username' => 'ops', 'avatar' => null],
                ],
                labels: ['Pricing'],
                projectType: 'PS & SWP: Back-end',
                description: <<<'MD'
Build and publish the Q1 freight matrix for the Midwest lanes so sales can quote without pinging dispatch.
MD,
                activity: now()->subHours(3)->toIso8601String(),
            ),
            $this->card(
                id: 'sample-onboarding-kit',
                name: 'Finish the contractor onboarding kit',
                kind: null,
                listId: 'sample-triage',
                listName: 'Triage',
                due: now()->subDays(2)->toIso8601String(),
                members: [],
                labels: ['Docs'],
                projectType: 'GO Green',
                description: <<<'MD'
Assemble the contractor onboarding packet: W-9, insurance checklist, and portal access steps.
MD,
                activity: now()->subDay()->toIso8601String(),
            ),
        ];

        $boardLists = $this->boardLists();
        $grouped = [];

        foreach ($cards as $index => $card) {
            $grouped[(string) $card['list_id']][] = $index;
        }

        foreach ($grouped as $indexes) {
            $total = count($indexes);

            foreach ($indexes as $position => $cardIndex) {
                $cards[$cardIndex]['list_index'] = $position + 1;
                $cards[$cardIndex]['list_total'] = $total;
                $cards[$cardIndex]['board_lists'] = $boardLists;
            }
        }

        return $cards;
    }

    /**
     * @param  list<array{name: string, username: string, avatar: null}>  $members
     * @param  list<array{name: string, items: list<array{name: string, complete: bool}>}>  $checklists
     * @param  list<array{author: string, text: string, at: string}>  $comments
     * @param  list<array{name: string, url: string}>  $attachments
     * @param  list<string>  $labels
     * @return array<string, mixed>
     */
    private function card(
        string $id,
        string $name,
        ?string $kind,
        string $listId,
        string $listName,
        string $description,
        string $activity,
        ?string $due = null,
        bool $dueComplete = false,
        array $members = [],
        array $checklists = [],
        array $comments = [],
        array $attachments = [],
        array $labels = [],
        ?string $createdAt = null,
        ?string $projectType = null,
    ): array {
        $done = 0;
        $total = 0;

        foreach ($checklists as $checklist) {
            foreach ($checklist['items'] as $item) {
                $total++;

                if ($item['complete']) {
                    $done++;
                }
            }
        }

        $labelRows = [];

        if ($kind !== null) {
            $kindLabel = match ($kind) {
                'bug' => 'Bug',
                'bugfix' => 'Bugfix',
                'task' => 'Task',
                default => ucfirst($kind),
            };
            $labelRows[] = [
                'name' => $kindLabel,
                'kind' => $kind,
                'color' => match ($kind) {
                    'bug' => 'red',
                    'bugfix' => 'green',
                    'task' => 'blue',
                    default => null,
                },
            ];
        }

        foreach ($labels as $label) {
            $labelRows[] = [
                'name' => $label,
                'kind' => null,
                'color' => null,
            ];
        }

        return [
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'excerpt' => CardMarkdown::excerpt($description),
            'html' => CardMarkdown::toHtml($description),
            'url' => null,
            'board_id' => 'sample-northline',
            'board_name' => 'Northline QA (sample)',
            'list_id' => $listId,
            'list_name' => $listName,
            'list_index' => 0,
            'list_total' => 0,
            'board_lists' => [],
            'kinds' => $kind !== null ? [$kind] : [],
            'project_type' => $projectType,
            'labels' => $labelRows,
            'due' => $due,
            'due_complete' => $dueComplete,
            'overdue' => $due !== null && ! $dueComplete && Carbon::parse($due)->isPast(),
            'members' => $members,
            'attachments' => $attachments,
            'checklists' => $checklists,
            'comments' => $comments,
            'comment_count' => count($comments),
            'created_at' => $createdAt ?? $activity,
            'last_activity' => $activity,
            'checklist_done' => $done,
            'checklist_total' => $total,
        ];
    }
}
