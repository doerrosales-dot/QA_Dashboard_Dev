<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTrelloCards;
use Tests\TestCase;

class CardIndexTest extends TestCase
{
    use BuildsTrelloCards;

    public function test_dashboard_renders_sample_bug_and_bugfix_cards(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Sample board');
        $response->assertSee('Map pin lands on the previous job');
        $response->assertSee('Compress site photos before upload');
        $response->assertSee('Overdue');
    }

    public function test_bug_filter_hides_bugfix_cards(): void
    {
        $response = $this->get('/?tag=bug');

        $response->assertOk();
        $response->assertSee('Map pin lands on the previous job');
        $response->assertDontSee('Compress site photos before upload');
    }

    public function test_search_matches_card_text(): void
    {
        $response = $this->get('/?q=Safari');

        $response->assertOk();
        $response->assertSee('Safari SSO returns to the login screen');
        $response->assertDontSee('Map pin lands on the previous job');
    }

    public function test_overdue_filter_keeps_past_due_cards(): void
    {
        $response = $this->get('/?due=overdue');

        $response->assertOk();
        $response->assertSee('Map pin lands on the previous job');
        $response->assertDontSee('Compress site photos before upload');
        $response->assertDontSee('Safari SSO returns to the login screen');
    }

    public function test_dangerous_search_text_is_escaped(): void
    {
        $response = $this->get('/?q='.urlencode('<script>alert(1)</script>'));

        $response->assertOk();
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_live_board_drops_cards_without_bug_or_bugfix_labels(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Button <script>alert(1)</script>', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
                $this->trelloCard('cccccccccccccccccccccccc', 'Ship the export', [
                    ['name' => 'Idea', 'color' => 'blue'],
                ]),
                $this->trelloCard('dddddddddddddddddddddddd', 'Guard the empty van', [
                    ['name' => 'Bug fix', 'color' => 'green'],
                ]),
            ])),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Button');
        $response->assertSee('Guard the empty van');
        $response->assertDontSee('Ship the export');
        $response->assertDontSee('<script>alert(1)</script>', false);
        $response->assertDontSee('super-secret-token');
    }

    public function test_trello_rejection_renders_a_safe_error(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/*' => Http::response([
                'message' => 'invalid token super-secret-token',
            ], 401),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Trello rejected the API key or token');
        $response->assertDontSee('super-secret-token');
        $response->assertDontSee('Map pin lands on the previous job');
    }

    public function test_search_is_used_when_no_board_is_configured(): void
    {
        $this->connectTrello(null);
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/search*' => function (Request $request) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $label = $query['query'] ?? '';

                $card = $label === 'label:bugfix'
                    ? $this->searchedCard('dddddddddddddddddddddddd', 'Guard the empty van', 'Bugfix')
                    : $this->searchedCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Button overlaps the total', 'Bug');

                return Http::response(['cards' => [$card]]);
            },
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Button overlaps the total');
        $response->assertSee('Guard the empty van');
        $response->assertDontSee('super-secret-token');

        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->url() !== ''
                && parse_url($request->url(), PHP_URL_HOST) === 'api.trello.com'
                && ($query['query'] ?? null) === 'label:bug';
        });
    }

    public function test_sync_loads_a_fresh_copy_from_trello(): void
    {
        $this->connectTrello();
        $payloads = [
            $this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'First title', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
            ]),
            $this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Second title', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
            ]),
        ];

        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => function () use (&$payloads) {
                return Http::response(array_shift($payloads));
            },
        ]);

        $this->get('/')->assertSee('First title');

        $this->get('/')->assertSee('First title')->assertDontSee('Second title');

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('syncs.store'))
            ->assertRedirect(route('cards.index', absolute: false));

        $this->get('/')->assertSee('Second title')->assertDontSee('First title');
    }

    /**
     * @return array<string, mixed>
     */
    private function searchedCard(string $id, string $name, string $label): array
    {
        return array_merge($this->trelloCard($id, $name, [
            ['name' => $label, 'color' => 'red'],
        ]), [
            'board' => ['id' => 'aaaaaaaaaaaaaaaaaaaaaaaa', 'name' => 'Release'],
            'list' => ['id' => '111111111111111111111111', 'name' => 'Triage'],
            'members' => [
                ['fullName' => 'QA', 'username' => 'qa', 'avatarUrl' => null],
            ],
        ]);
    }
}
