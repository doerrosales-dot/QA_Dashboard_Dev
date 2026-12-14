<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTrelloCards;
use Tests\TestCase;

class CardCommentStoreTest extends TestCase
{
    use BuildsTrelloCards;

    public function test_comment_is_posted_to_trello_and_the_card_reloads(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();

        $posted = false;

        $deskCard = $this->trelloCard(
            'bbbbbbbbbbbbbbbbbbbbbbbb',
            'Button overlaps the total',
            [['name' => 'Bug', 'color' => 'red']],
        );

        Http::fake(function (Request $request) use (&$posted, $deskCard) {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            if (str_ends_with($path, '/actions/comments')) {
                $posted = true;

                return Http::response([
                    'id' => 'cccccccccccccccccccccccc',
                    'type' => 'commentCard',
                    'data' => ['text' => 'Ship after QA signs off.'],
                ]);
            }

            if (str_contains($path, '/boards/') && str_contains($path, '/lists')) {
                return Http::response([
                    ['id' => '111111111111111111111111', 'name' => 'Triage', 'pos' => 1],
                ]);
            }

            if (str_contains($path, '/boards/') && str_contains($path, '/customFields')) {
                return Http::response([]);
            }

            if (str_contains($path, '/lists/') && str_contains($path, '/cards')) {
                return Http::response([
                    ['id' => 'bbbbbbbbbbbbbbbbbbbbbbbb', 'pos' => 100],
                ]);
            }

            if (preg_match('#/boards/[A-Za-z0-9_-]+$#', $path) === 1) {
                return Http::response($this->trelloBoard([$deskCard]));
            }

            if (preg_match('#/cards/[a-f0-9]{24}$#', $path) === 1) {
                $actions = $posted
                    ? [[
                        'type' => 'commentCard',
                        'date' => '2026-12-11T08:00:00.000Z',
                        'data' => ['text' => 'Ship after QA signs off.'],
                        'memberCreator' => ['fullName' => 'QA', 'username' => 'qa'],
                    ]]
                    : [];

                return Http::response(array_merge($deskCard, ['actions' => $actions]));
            }

            return Http::response(['message' => 'unexpected '.$path], 500);
        });

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('cards.comments.store', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb']), [
                'comment' => 'Ship after QA signs off.',
            ])
            ->assertRedirect(route('cards.show', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], false))
            ->assertSessionHas('status');

        Http::assertSent(function (Request $request): bool {
            $path = (string) parse_url($request->url(), PHP_URL_PATH);

            return str_ends_with($path, '/actions/comments')
                && $request->method() === 'POST'
                && ($request['text'] ?? null) === 'Ship after QA signs off.';
        });

        $this->get(route('cards.show', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], false))
            ->assertOk()
            ->assertSee('Ship after QA signs off.')
            ->assertSee('Add a comment')
            ->assertDontSee('super-secret-token');
    }

    public function test_empty_comment_is_rejected(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from(route('cards.show', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], false))
            ->post(route('cards.comments.store', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb']), [
                'comment' => '   ',
            ])
            ->assertRedirect(route('cards.show', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], false))
            ->assertSessionHasErrors('comment');

        Http::assertNothingSent();
    }

    public function test_sample_card_cannot_receive_a_comment(): void
    {
        Http::preventStrayRequests();
        Http::fake();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('cards.comments.store', ['card' => 'sample-map-pin']), [
                'comment' => 'Should not post.',
            ])
            ->assertRedirect(route('cards.show', ['card' => 'sample-map-pin'], false))
            ->assertSessionHasErrors('comment');

        Http::assertNothingSent();
    }

    public function test_cross_site_comment_is_forbidden(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post(route('cards.comments.store', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb']), [
                'comment' => 'Nope.',
            ])
            ->assertForbidden();
    }

    public function test_comment_from_another_board_is_rejected(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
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

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('cards.comments.store', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb']), [
                'comment' => 'Should stay off this desk.',
            ])
            ->assertRedirect(route('cards.show', ['card' => 'bbbbbbbbbbbbbbbbbbbbbbbb'], false))
            ->assertSessionHasErrors('comment');

        Http::assertNotSent(function (Request $request): bool {
            return str_contains($request->url(), '/actions/comments');
        });
    }
}
