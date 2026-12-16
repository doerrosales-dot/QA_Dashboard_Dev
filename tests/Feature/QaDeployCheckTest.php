<?php

namespace Tests\Feature;

use App\Models\QaTestRun;
use App\Services\QaDeployCheckPlan;
use Database\Seeders\QaPilotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaDeployCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_runner_page_advertises_expanded_deploy_check(): void
    {
        $this->get('/qa-pilot?tab=runner')
            ->assertOk()
            ->assertSee('Full Deploy Check')
            ->assertSee('pnpm run test:deploy');

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee(QaDeployCheckPlan::assertionLabel())
            ->assertSee('expanded edge cases');
    }

    public function test_deploy_check_stream_on_local_records_a_green_run_with_edge_cases(): void
    {
        $totals = QaDeployCheckPlan::totals('local');

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'local',
            'runner' => 'deploy_check',
            'cache_mode' => 'normal',
        ], false));

        $response->assertOk();
        $this->assertStringContainsString('text/event-stream', (string) $response->headers->get('Content-Type'));

        $body = $response->streamedContent();

        $this->assertStringContainsString('pnpm run test:deploy', $body);
        $this->assertStringContainsString('[suite 1/7] Login', $body);
        $this->assertStringContainsString('[edge-case] Login · Expired session mid-cart recovers to login then returns to cart [PASS]', $body);
        $this->assertStringContainsString('[edge-case] Search · gclid/utm params never become facet filters [PASS]', $body);
        $this->assertStringContainsString('[edge-case] Checkout · HTTP 410 expired order intent recovers without charging again [PASS]', $body);
        $this->assertStringContainsString('[edge-case] Navigation · Auth/cart/account paths clear last-category cookies [PASS]', $body);
        $this->assertStringContainsString('Gate: GO', $body);
        $this->assertStringNotContainsString('[fail]', $body);

        $run = QaTestRun::query()->where('runner_type', 'deploy_check')->where('environment', 'local')->latest('id')->first();

        $this->assertNotNull($run);
        $this->assertSame('GO', $run->gate);
        $this->assertSame($totals['total'], $run->total_tests);
        $this->assertSame($totals['passed'], $run->passed_tests);
        $this->assertSame(0, $run->failed_tests);
        $this->assertFalse($run->cloudflare_challenged);
        $this->assertCount(7, $run->suites_json);
        $this->assertDatabaseCount('qa_defects', 0);
    }

    public function test_deploy_check_stream_on_live_flags_known_failures_and_cloudflare(): void
    {
        $totals = QaDeployCheckPlan::totals('live');

        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'live',
            'runner' => 'deploy_check',
            'cache_mode' => 'no-cache',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();

        $this->assertStringContainsString('[fail] Search · Facet filter count mismatches collection/color chips (MINOR: LIVE-SRCH08)', $body);
        $this->assertStringContainsString('[fail] Checkout · Legacy /checkout returns 404 instead of redirecting to /checkout-v2 (MAJOR: LIVE-CO002 / NL012)', $body);
        $this->assertStringContainsString('[fail] Checkout · Express wallet shipping mismatch allows charge without address (MAJOR: NL146b / NL146)', $body);
        $this->assertStringContainsString('Cloudflare Turnstile HTTP 403', $body);
        $this->assertStringContainsString('Cache-Control: no-cache', $body);
        $this->assertStringContainsString('Gate: CONDITIONAL', $body);

        $run = QaTestRun::query()->where('runner_type', 'deploy_check')->where('environment', 'live')->latest('id')->first();

        $this->assertNotNull($run);
        $this->assertSame('CONDITIONAL', $run->gate);
        $this->assertSame('no-cache', $run->cache_mode);
        $this->assertSame($totals['total'], $run->total_tests);
        $this->assertSame($totals['failed'], $run->failed_tests);
        $this->assertSame(2, $run->major_count);
        $this->assertSame(1, $run->minor_count);
        $this->assertTrue($run->cloudflare_challenged);
    }

    public function test_deploy_check_defaults_invalid_runner_and_environment_safely(): void
    {
        $response = $this->get(route('qa-pilot.runs.stream', [
            'environment' => 'staging-unknown',
            'runner' => 'not-a-real-runner',
        ], false));

        $response->assertOk();
        $body = $response->streamedContent();

        $this->assertStringContainsString('Environment: live (https://www.plumbersstock.com)', $body);
        $this->assertStringContainsString('pnpm run test:deploy', $body);

        $run = QaTestRun::query()->latest('id')->first();
        $this->assertNotNull($run);
        $this->assertSame('live', $run->environment);
        $this->assertSame('deploy_check', $run->runner_type);
    }

    public function test_seeded_overview_shows_expanded_assertion_count(): void
    {
        $this->seed(QaPilotSeeder::class);

        $totals = QaDeployCheckPlan::totals('live');

        $this->get('/qa-pilot')
            ->assertOk()
            ->assertSee((string) $totals['total'])
            ->assertSee('Login')
            ->assertSee('Checkout')
            ->assertSee('Navigation');
    }
}
