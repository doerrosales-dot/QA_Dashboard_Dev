<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTrelloCards;
use Tests\TestCase;

class ProjectListTest extends TestCase
{
    use BuildsTrelloCards;

    public function test_project_list_is_in_navigation_and_shows_sample_project_cards(): void
    {
        $this->get('/projects')
            ->assertOk()
            ->assertSee('Project List')
            ->assertSee('Publish the freight matrix for Q1 lanes')
            ->assertSee('Finish the contractor onboarding kit')
            ->assertSee('PS & SWP: Back-end')
            ->assertSee('GO Green')
            ->assertDontSee('Map pin lands on the previous job')
            ->assertDontSee('Compress site photos before upload');
    }

    public function test_bug_list_excludes_project_type_cards_without_bug_labels(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Map pin lands on the previous job')
            ->assertDontSee('Publish the freight matrix for Q1 lanes')
            ->assertDontSee('Finish the contractor onboarding kit');
    }

    public function test_project_list_uses_type_field_and_keeps_bug_labeled_cards_on_bug_list(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $this->trelloCard('bbbbbbbbbbbbbbbbbbbbbbbb', 'Button overlaps the total', [
                    ['name' => 'Bug', 'color' => 'red'],
                ]),
                $this->trelloCard('cccccccccccccccccccccccc', 'Ship the export', [
                    ['name' => 'Idea', 'color' => 'blue'],
                ]),
                $this->trelloProjectCard('dddddddddddddddddddddddd', 'Launch partner portal'),
                $this->trelloProjectCard(
                    'eeeeeeeeeeeeeeeeeeeeeeee',
                    'Backend bug with project type',
                    labels: [['name' => 'Bug', 'color' => 'red']],
                ),
                $this->trelloProjectCard(
                    'ffffffffffffffffffffffff',
                    'Marketplace rollout',
                    typeOptionId: 'typeoptmarketplacesaaaaaa',
                ),
                $this->trelloProjectCard(
                    '999999999999999999999999',
                    'Blocked marketplace cleanup',
                    typeOptionId: 'typeoptmarketplacesaaaaaa',
                    extra: [
                        'idList' => '444444444444444444444444',
                        'list' => [
                            'id' => '444444444444444444444444',
                            'name' => 'Blocked',
                        ],
                    ],
                ),
                $this->trelloCard('aaaaaaaaaaaaaaaaaaaaaaaa', 'Urgent only', [], [
                    'customFieldItems' => [[
                        'idCustomField' => 'typefieldaaaaaaaaaaaaaaaa',
                        'idValue' => 'typeoptbugsurgentaaaaaaaa',
                    ]],
                ]),
            ])),
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Launch partner portal')
            ->assertSee('Marketplace rollout')
            ->assertDontSee('Button overlaps the total')
            ->assertDontSee('Ship the export')
            ->assertDontSee('Backend bug with project type')
            ->assertDontSee('Urgent only')
            ->assertDontSee('Blocked marketplace cleanup');

        $this->get('/')
            ->assertOk()
            ->assertSee('Button overlaps the total')
            ->assertSee('Backend bug with project type')
            ->assertDontSee('Launch partner portal')
            ->assertDontSee('Marketplace rollout')
            ->assertDontSee('Blocked marketplace cleanup');
    }

    public function test_project_list_excludes_blocked_list_cards(): void
    {
        $this->connectTrello();
        Http::preventStrayRequests();
        Http::fake([
            'api.trello.com/1/boards/*' => Http::response($this->trelloBoard([
                $this->trelloProjectCard('dddddddddddddddddddddddd', 'Launch partner portal'),
                $this->trelloProjectCard(
                    '999999999999999999999999',
                    'Blocked marketplace cleanup',
                    typeOptionId: 'typeoptmarketplacesaaaaaa',
                    extra: [
                        'idList' => '444444444444444444444444',
                        'list' => [
                            'id' => '444444444444444444444444',
                            'name' => 'Blocked',
                        ],
                    ],
                ),
            ])),
        ]);

        $this->get('/projects')
            ->assertOk()
            ->assertSee('Launch partner portal')
            ->assertSee('Cards in the Blocked list are hidden')
            ->assertDontSee('Blocked marketplace cleanup');
    }

    public function test_card_opened_from_project_list_keeps_project_nav_active(): void
    {
        $html = $this->get('/cards/sample-freight-matrix?from=projects')
            ->assertOk()
            ->assertSee('Back to project list')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/href="[^"]*\/projects"[^>]*aria-current="page"/',
            $html,
        );
        $this->assertDoesNotMatchRegularExpression(
            '/href="[^"]*\/"[^>]*aria-current="page"[^>]*>\s*Bug List/',
            $html,
        );
    }

    public function test_project_search_and_overdue_filters_work(): void
    {
        $this->get('/projects?q=freight')
            ->assertOk()
            ->assertSee('Publish the freight matrix for Q1 lanes')
            ->assertDontSee('Finish the contractor onboarding kit');

        $this->get('/projects?due=overdue')
            ->assertOk()
            ->assertSee('Finish the contractor onboarding kit')
            ->assertDontSee('Publish the freight matrix for Q1 lanes');

        $this->get('/projects?q='.urlencode('GO Green'))
            ->assertOk()
            ->assertSee('Finish the contractor onboarding kit')
            ->assertDontSee('Publish the freight matrix for Q1 lanes');
    }
}
