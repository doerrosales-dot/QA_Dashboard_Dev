<?php

namespace Tests\Feature;

use Tests\Concerns\BuildsTrelloCards;
use Tests\TestCase;

class SyncStoreTest extends TestCase
{
    use BuildsTrelloCards;

    public function test_cross_site_sync_is_forbidden(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post(route('syncs.store'))
            ->assertForbidden();
    }

    public function test_sync_without_origin_or_fetch_site_is_forbidden(): void
    {
        $this->post(route('syncs.store'))->assertForbidden();
    }

    public function test_same_origin_sync_redirects_to_the_board(): void
    {
        $this->connectTrello();

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('syncs.store'), ['tag' => 'bug'])
            ->assertRedirect(route('cards.index', ['tag' => 'bug'], false))
            ->assertSessionHas('status');
    }

    public function test_sync_without_trello_credentials_explains_the_problem(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('syncs.store'))
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertSessionHasErrors('sync');
    }

    public function test_sync_with_an_origin_and_no_fetch_site_redirects(): void
    {
        $this->connectTrello();

        $this->withHeader('Origin', 'https://example.com')
            ->post(route('syncs.store'))
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertSessionHas('status');
    }

    public function test_sync_returns_to_the_card_when_one_is_posted(): void
    {
        $this->connectTrello();

        $this->withHeader('Sec-Fetch-Site', 'none')
            ->post(route('syncs.store'), [
                'card' => 'sample-map-pin',
                'q' => 'pin',
            ])
            ->assertRedirect(route('cards.show', ['card' => 'sample-map-pin', 'q' => 'pin'], false))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }

    public function test_browsing_does_not_block_sync(): void
    {
        $this->connectTrello();

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->get('/')->assertOk();
        }

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('syncs.store'))
            ->assertRedirect(route('cards.index', absolute: false));
    }

    public function test_repeated_sync_shows_a_wait_message(): void
    {
        $this->connectTrello();

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->withHeader('Sec-Fetch-Site', 'same-origin')
                ->post(route('syncs.store'))
                ->assertRedirect();
        }

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from(route('cards.index'))
            ->post(route('syncs.store'))
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertSessionHasErrors([
                'sync' => 'Sync was used too many times. Wait a minute and try again.',
            ]);
    }

    public function test_invalid_sync_filter_is_rejected(): void
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->from(route('cards.index'))
            ->post(route('syncs.store'), ['tag' => 'not-a-tag'])
            ->assertRedirect(route('cards.index', absolute: false))
            ->assertSessionHasErrors([
                'tag' => 'The selected tag is invalid.',
            ]);
    }
}
