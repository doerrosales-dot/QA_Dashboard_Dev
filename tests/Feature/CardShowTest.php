<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTrelloCards;
use Tests\TestCase;

class CardShowTest extends TestCase
{
    use BuildsTrelloCards;

    public function test_sample_card_shows_description_checklist_and_comment(): void
    {
        $response = $this->get('/cards/sample-map-pin');

        $response->assertOk();
        $response->assertSee('Map pin lands on the previous job');
        $response->assertSee('The pin should move to the next stop.');
        $response->assertSee('Confirm the pin moves to the next stop');
        $response->assertSee('The pin only refreshes after a cold start.');
        $response->assertSee('China time');
        $response->assertSee('Triage');
        $response->assertSee('Card 1 of 2');
        $response->assertSee('In progress');
        $response->assertSee('Ready for QA');
    }

    public function test_unknown_card_returns_404(): void
    {
        $this->get('/cards/missing-card')
            ->assertNotFound()
            ->assertSee('That card is not on this desk');
    }

    public function test_card_description_strips_script_and_javascript_links(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        $card = $this->trelloCard(
            'bbbbbbbbbbbbbbbbbbbbbbbb',
            'Button <script>alert(1)</script>',
            [['name' => 'Bug', 'color' => 'red']],
            ['desc' => "# Overlap\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))\n\n<img src=\"x\" onerror=\"alert(1)\">\n\nSee [the notes](https://example.com/notes)."],
        );
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $card,
                $this->trelloCard('eeeeeeeeeeeeeeeeeeeeeeee', 'Other bug', [['name' => 'Bug', 'color' => 'red']], [
                    'idList' => '333333333333333333333333',
                    'list' => ['id' => '333333333333333333333333', 'name' => 'Current Sprint'],
                    'pos' => 200,
                ]),
            ])),
            'api.trello.com/1/cards/*' => Http::response($card),
            'api.trello.com/1/boards/*/lists*' => Http::response([
                ['id' => '111111111111111111111111', 'name' => 'Triage', 'pos' => 1],
                ['id' => '333333333333333333333333', 'name' => 'Current Sprint', 'pos' => 2],
            ]),
            'api.trello.com/1/lists/*/cards*' => Http::response([
                ['id' => 'bbbbbbbbbbbbbbbbbbbbbbbb', 'pos' => 100],
                ['id' => 'eeeeeeeeeeeeeeeeeeeeeeee', 'pos' => 200],
            ]),
        ]);

        $response = $this->get('/cards/bbbbbbbbbbbbbbbbbbbbbbbb');

        $response->assertOk();
        $response->assertSee('Overlap');
        $response->assertSee('https://example.com/notes', false);
        $response->assertSee('Triage');
        $response->assertSee('Card 1 of 2');
        $response->assertDontSee('<script>', false);
        $response->assertDontSee('javascript:', false);
        $response->assertDontSee('onerror', false);
        $response->assertDontSee('super-secret-token');
    }

    public function test_card_from_another_board_returns_404(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $this->trelloCard('eeeeeeeeeeeeeeeeeeeeeeee', 'Local bug', [['name' => 'Bug', 'color' => 'red']]),
            ])),
            'api.trello.com/1/cards/*' => Http::response($this->trelloCard(
                'bbbbbbbbbbbbbbbbbbbbbbbb',
                'Foreign bug',
                [['name' => 'Bug', 'color' => 'red']],
                [
                    'idBoard' => 'dddddddddddddddddddddddd',
                    'board' => ['id' => 'dddddddddddddddddddddddd', 'name' => 'Other', 'url' => 'https://trello.com/b/other/other'],
                ],
            )),
        ]);

        $this->get('/cards/bbbbbbbbbbbbbbbbbbbbbbbb')->assertNotFound();
    }

    public function test_card_without_bug_label_returns_404(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $this->trelloCard(
                    'cccccccccccccccccccccccc',
                    'Ship the export',
                    [['name' => 'Idea', 'color' => 'blue']],
                ),
            ])),
            'api.trello.com/1/cards/*' => Http::response($this->trelloCard(
                'cccccccccccccccccccccccc',
                'Ship the export',
                [['name' => 'Idea', 'color' => 'blue']],
            )),
        ]);

        $this->get('/cards/cccccccccccccccccccccccc')->assertNotFound();
    }

    public function test_sample_id_does_not_call_trello_when_live(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake();

        $this->get('/cards/sample-map-pin')->assertNotFound();

        Http::assertNothingSent();
    }
}
