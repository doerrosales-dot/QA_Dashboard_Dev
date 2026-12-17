<?php

namespace Tests\Feature;

use App\Models\QaDefect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedTriageTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_triages_page_renders_empty_state(): void
    {
        $this->get('/saved-triages')
            ->assertOk()
            ->assertSee('Saved Triages')
            ->assertSee('No saved triages yet.')
            ->assertSee('QA System Pilot');
    }

    public function test_saved_triages_page_renders_filtered_empty_state(): void
    {
        QaDefect::query()->create([
            'code' => 'TRIAGE-FILTER',
            'title' => 'Filtered triage seed',
            'suite' => 'Checkout',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/checkout',
            'http_status' => 500,
            'expected' => '200 OK',
            'actual' => '500',
            'root_cause' => 'Seed',
            'recommended_fix' => 'Seed',
            'severity' => 'Minor',
            'ownership' => 'Backend / API',
            'status' => 'Open',
            'cloudflare_flagged' => false,
        ]);

        $this->get('/saved-triages?severity=Critical')
            ->assertOk()
            ->assertSee('No saved triages match the current filter.')
            ->assertSee('Clear filters');
    }

    public function test_user_can_view_and_filter_saved_triages(): void
    {
        QaDefect::query()->create([
            'code' => 'TRIAGE-001',
            'title' => 'Checkout redirect returns 404',
            'suite' => 'Checkout',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/checkout',
            'http_status' => 404,
            'expected' => '200 OK',
            'actual' => '404 Not Found',
            'root_cause' => 'Missing Nginx redirect',
            'recommended_fix' => 'Add 301 rule in Nginx',
            'severity' => 'Critical',
            'ownership' => 'Edge / CDN / Nginx',
            'status' => 'Open',
            'cloudflare_flagged' => false,
        ]);

        QaDefect::query()->create([
            'code' => 'TRIAGE-002',
            'title' => 'Search filter spacing off',
            'suite' => 'Search',
            'environment' => 'dev',
            'url' => 'http://dev.lite.plumbersstock.com/search',
            'http_status' => 200,
            'expected' => 'Aligned chips',
            'actual' => 'Wrapped unevenly',
            'root_cause' => 'Missing flex gap',
            'recommended_fix' => 'Add gap-2 utility',
            'severity' => 'Minor',
            'ownership' => 'Frontend - PSLite',
            'status' => 'Verified Closed',
            'cloudflare_flagged' => false,
        ]);

        $response = $this->withSession(['desk_authenticated' => true])
            ->get('/saved-triages');

        $response->assertOk()
            ->assertSee('Saved Triages')
            ->assertSee('TRIAGE-001')
            ->assertSee('TRIAGE-002')
            ->assertSee('Missing Nginx redirect')
            ->assertSee('Add 301 rule in Nginx');

        $filtered = $this->withSession(['desk_authenticated' => true])
            ->get('/saved-triages?severity=Critical&q=Nginx');

        $filtered->assertOk()
            ->assertSee('TRIAGE-001')
            ->assertDontSee('TRIAGE-002');
    }
}
