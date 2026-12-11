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
        $response->assertSee('Triage');
        $response->assertSee('Card 1 of 2');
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

    public function test_live_desk_asks_for_one_board_instead_of_searching(): void
    {
        $this->connectTrello(null);
        Http::preventStrayRequests();
        Http::fake();

        $this->get('/')
            ->assertOk()
            ->assertSee('Open a board')
            ->assertDontSee('Map pin lands on the previous job');

        Http::assertNothingSent();
    }

    public function test_board_link_loads_bug_cards_from_that_board_only(): void
    {
        $this->connectTrello(null);
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/Zm9vQmFy*' => Http::response($this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Button overlaps the total', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
                $this->trelloCard('cccccccccccccccccccccccc', 'Ship the export', [
                    ['name' => 'Idea', 'color' => 'blue'],
                ]),
            ])),
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/boards', ['board' => 'https://trello.com/b/Zm9vQmFy/release'])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->get('/')
            ->assertOk()
            ->assertSee('Button overlaps the total')
            ->assertSee('Bug and bugfix cards on Release')
            ->assertDontSee('Ship the export')
            ->assertDontSee('super-secret-token');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/boards/Zm9vQmFy')
                && ! str_contains($request->url(), '/search');
        });
    }

    public function test_devden_scrum_board_link_loads_only_bug_cards(): void
    {
        $this->connectTrello(null);
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/5oj0clmi*' => Http::response($this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Map pin lands on the previous job', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
                $this->trelloCard('cccccccccccccccccccccccc', 'Ship the export', [
                    ['name' => 'Idea', 'color' => 'blue'],
                ]),
                $this->trelloCard('dddddddddddddddddddddddd', 'Compress site photos before upload', [
                    ['name' => 'Bugfix', 'color' => 'green'],
                ]),
            ])),
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/boards', ['board' => 'https://trello.com/b/5oj0clmi/devdenph-scrum-board'])
            ->assertRedirect(route('cards.index', absolute: false));

        $this->get('/')
            ->assertOk()
            ->assertSee('Map pin lands on the previous job')
            ->assertSee('Compress site photos before upload')
            ->assertDontSee('Ship the export');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/boards/5oj0clmi')
                && ! str_contains($request->url(), '/search');
        });
    }

    public function test_board_link_must_be_a_trello_board(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post('/boards', ['board' => 'https://example.com/b/Zm9vQmFy/release'])
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertSessionHasErrors('board');
    }

    public function test_cross_site_board_change_is_forbidden(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post('/boards', ['board' => 'https://trello.com/b/Zm9vQmFy/release'])
            ->assertForbidden();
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
}
