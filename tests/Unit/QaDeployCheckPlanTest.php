<?php

namespace Tests\Unit;

use App\Services\QaDeployCheckPlan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QaDeployCheckPlanTest extends TestCase
{
    public function test_catalog_covers_seven_core_suites_with_named_cases_and_edge_cases(): void
    {
        $catalog = QaDeployCheckPlan::catalog();

        $this->assertCount(7, $catalog);
        $this->assertSame(
            ['Login', 'Registration', 'Search', 'Category', 'Checkout', 'Orders', 'Navigation'],
            array_column($catalog, 'name'),
        );

        foreach ($catalog as $suite) {
            $this->assertGreaterThan(0, $suite['total']);
            $this->assertNotEmpty($suite['cases']);
            $this->assertNotEmpty($suite['edge_cases']);
            $this->assertGreaterThanOrEqual(8, count($suite['cases']) + count($suite['edge_cases']));
        }
    }

    public function test_local_and_dev_plans_are_fully_green(): void
    {
        foreach (['local', 'dev'] as $environment) {
            $totals = QaDeployCheckPlan::totals($environment);

            $this->assertSame(0, $totals['failed']);
            $this->assertSame($totals['total'], $totals['passed']);
            $this->assertSame(7, $totals['suites']);
            $this->assertGreaterThan(599, $totals['total']);
        }
    }

    public function test_live_plan_keeps_known_search_and_checkout_failures(): void
    {
        $plan = QaDeployCheckPlan::planFor('live');
        $byName = collect($plan)->keyBy('name');

        $this->assertSame(1, $byName['Search']['failed']);
        $this->assertSame('LIVE-SRCH08', $byName['Search']['failures'][0]['code']);
        $this->assertSame('minor', $byName['Search']['failures'][0]['severity']);

        $this->assertSame(2, $byName['Checkout']['failed']);
        $this->assertSame('major', $byName['Checkout']['failures'][0]['severity']);
        $this->assertSame('LIVE-CO002 / NL012', $byName['Checkout']['failures'][0]['code']);
        $this->assertSame('NL146b / NL146', $byName['Checkout']['failures'][1]['code']);

        $totals = QaDeployCheckPlan::totals('live');
        $this->assertSame(3, $totals['failed']);
        $this->assertSame($totals['total'] - 3, $totals['passed']);
    }

    #[DataProvider('edgeCaseProvider')]
    public function test_catalog_includes_critical_edge_cases(string $suite, string $needle): void
    {
        $match = collect(QaDeployCheckPlan::catalog())->firstWhere('name', $suite);

        $this->assertNotNull($match);
        $this->assertTrue(
            collect($match['edge_cases'])->contains(fn (string $case): bool => str_contains($case, $needle)),
            "Expected {$suite} edge cases to mention [{$needle}]",
        );
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function edgeCaseProvider(): array
    {
        return [
            'login session recovery' => ['Login', 'Expired session'],
            'login prostock logout' => ['Login', 'ProStock access is denied after logout'],
            'search tracking isolation' => ['Search', 'gclid/utm'],
            'category checkout-v2 memory' => ['Category', '/checkout-v2'],
            'checkout expired intent' => ['Checkout', 'HTTP 410'],
            'checkout express without shipping' => ['Checkout', 'Express checkout without shipping'],
            'orders login required' => ['Orders', 'Login-required'],
            'navigation cms rewrite' => ['Navigation', 'images.plumbersstock.com'],
        ];
    }

    public function test_suite_results_mark_major_and_minor_statuses(): void
    {
        $results = collect(QaDeployCheckPlan::suiteResults(QaDeployCheckPlan::planFor('live')))->keyBy('name');

        $this->assertSame('passed', $results['Login']['status']);
        $this->assertSame('minor', $results['Search']['status']);
        $this->assertSame('major', $results['Checkout']['status']);
    }
}
