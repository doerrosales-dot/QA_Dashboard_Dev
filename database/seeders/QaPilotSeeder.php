<?php

namespace Database\Seeders;

use App\Models\QaAuditLog;
use App\Models\QaDefect;
use App\Models\QaPilotMilestone;
use App\Models\QaScheduledJob;
use App\Models\QaSignOff;
use App\Models\QaTestRun;
use App\Models\QaWebhookRule;
use Illuminate\Database\Seeder;

class QaPilotSeeder extends Seeder
{
    public function run(): void
    {
        if (! QaTestRun::query()->exists()) {
            $this->seedCoreRunsAndDefects();
        }

        $this->seedReleaseManagementExtras();
    }

    private function seedCoreRunsAndDefects(): void
    {

        $liveSuites = [
            ['name' => 'Login', 'total' => 64, 'passed' => 64, 'failed' => 0, 'duration' => 14, 'status' => 'passed'],
            ['name' => 'Registration', 'total' => 52, 'passed' => 52, 'failed' => 0, 'duration' => 16, 'status' => 'passed'],
            ['name' => 'Search', 'total' => 98, 'passed' => 97, 'failed' => 1, 'duration' => 24, 'status' => 'minor'],
            ['name' => 'Category', 'total' => 86, 'passed' => 86, 'failed' => 0, 'duration' => 21, 'status' => 'passed'],
            ['name' => 'Checkout', 'total' => 134, 'passed' => 132, 'failed' => 2, 'duration' => 42, 'status' => 'major'],
            ['name' => 'Orders', 'total' => 75, 'passed' => 75, 'failed' => 0, 'duration' => 19, 'status' => 'passed'],
            ['name' => 'Navigation', 'total' => 90, 'passed' => 90, 'failed' => 0, 'duration' => 18, 'status' => 'passed'],
        ];

        $devSuites = [
            ['name' => 'Login', 'total' => 64, 'passed' => 64, 'failed' => 0, 'duration' => 11, 'status' => 'passed'],
            ['name' => 'Registration', 'total' => 52, 'passed' => 52, 'failed' => 0, 'duration' => 13, 'status' => 'passed'],
            ['name' => 'Search', 'total' => 98, 'passed' => 98, 'failed' => 0, 'duration' => 18, 'status' => 'passed'],
            ['name' => 'Category', 'total' => 86, 'passed' => 86, 'failed' => 0, 'duration' => 17, 'status' => 'passed'],
            ['name' => 'Checkout', 'total' => 134, 'passed' => 134, 'failed' => 0, 'duration' => 33, 'status' => 'passed'],
            ['name' => 'Orders', 'total' => 75, 'passed' => 75, 'failed' => 0, 'duration' => 15, 'status' => 'passed'],
            ['name' => 'Navigation', 'total' => 90, 'passed' => 90, 'failed' => 0, 'duration' => 14, 'status' => 'passed'],
        ];

        $localRun = QaTestRun::query()->create([
            'environment' => 'local',
            'runner_type' => 'deploy_check',
            'command' => 'pnpm run test:deploy -- --env=local',
            'status' => 'passed',
            'gate' => 'GO',
            'total_tests' => 599,
            'passed_tests' => 599,
            'failed_tests' => 0,
            'pass_rate' => 100.00,
            'duration_seconds' => 108,
            'critical_count' => 0,
            'major_count' => 0,
            'minor_count' => 0,
            'cloudflare_challenged' => false,
            'suites_json' => $devSuites,
            'log_output' => "[local] pnpm run test:deploy\nAll 7 suites passed (599/599 assertions) in 108s.\nGate: GO",
            'started_at' => now()->subHours(5),
            'finished_at' => now()->subHours(5)->addSeconds(108),
        ]);

        QaTestRun::query()->create([
            'environment' => 'dev',
            'runner_type' => 'deploy_check',
            'command' => 'pnpm run test:deploy -- --env=dev',
            'status' => 'passed',
            'gate' => 'GO',
            'total_tests' => 599,
            'passed_tests' => 599,
            'failed_tests' => 0,
            'pass_rate' => 100.00,
            'duration_seconds' => 121,
            'critical_count' => 0,
            'major_count' => 0,
            'minor_count' => 0,
            'cloudflare_challenged' => false,
            'suites_json' => $devSuites,
            'log_output' => "[dev] pnpm run test:deploy\nAll 7 suites passed (599/599 assertions) in 121s.\nPost-Deployment PDF compiled: test-results/deploy-check/post-deployment-report-latest.pdf\nGate: GO",
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHours(2)->addSeconds(121),
        ]);

        $liveRun = QaTestRun::query()->create([
            'environment' => 'live',
            'runner_type' => 'deploy_check',
            'command' => 'pnpm run test:deploy',
            'status' => 'conditional',
            'gate' => 'CONDITIONAL',
            'total_tests' => 599,
            'passed_tests' => 596,
            'failed_tests' => 3,
            'pass_rate' => 99.50,
            'duration_seconds' => 154,
            'critical_count' => 0,
            'major_count' => 2,
            'minor_count' => 1,
            'cloudflare_challenged' => true,
            'suites_json' => $liveSuites,
            'log_output' => "[live] Target: https://www.plumbersstock.com\n[suite 1/7] Login ........... 64/64 PASS\n[suite 2/7] Registration .... 52/52 PASS\n[suite 3/7] Search .......... 97/98 (1 Minor: LIVE-SRCH08)\n[suite 4/7] Category ........ 86/86 PASS\n[suite 5/7] Checkout ........ 132/134 (2 Major: LIVE-CO002, NL146b)\n[suite 6/7] Orders .......... 75/75 PASS\n[suite 7/7] Navigation ...... 90/90 PASS\n[edge] Cloudflare Turnstile HTTP 403 (cf-mitigated: challenge) detected on headless probe -> Flagged for manual browser check.\n[pdf] Compiled test-results/failed-tests/failed-tests-latest.pdf\nGate: CONDITIONAL (0 Critical, 2 Major, 1 Minor)",
            'started_at' => now()->subMinutes(28),
            'finished_at' => now()->subMinutes(25),
        ]);

        QaTestRun::query()->create([
            'environment' => 'live',
            'runner_type' => 'playwright_smoke',
            'command' => 'pnpm run test:e2e:live',
            'status' => 'passed',
            'gate' => 'GO',
            'total_tests' => 48,
            'passed_tests' => 48,
            'failed_tests' => 0,
            'pass_rate' => 100.00,
            'duration_seconds' => 64,
            'critical_count' => 0,
            'major_count' => 0,
            'minor_count' => 0,
            'cloudflare_challenged' => true,
            'suites_json' => [
                ['name' => 'Site Pages Smoke', 'total' => 24, 'passed' => 24, 'failed' => 0, 'duration' => 31, 'status' => 'passed'],
                ['name' => 'Header/Nav/Footer Link Crawl', 'total' => 24, 'passed' => 24, 'failed' => 0, 'duration' => 33, 'status' => 'passed'],
            ],
            'log_output' => "[live] pnpm run test:e2e:live\n0 ChunkLoadError / Next.js client exceptions.\n0 soft-404 pages.\nNote: 1 route returned cf-mitigated: challenge (Cloudflare Turnstile) — verified manually.\nGate: GO",
            'started_at' => now()->subMinutes(18),
            'finished_at' => now()->subMinutes(17),
        ]);

        QaDefect::query()->create([
            'qa_test_run_id' => $liveRun->id,
            'code' => 'LIVE-CO002 / NL012',
            'title' => 'Legacy /checkout URL returns 404 instead of redirecting to /checkout-v2',
            'suite' => 'Checkout',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/checkout',
            'http_status' => 404,
            'expected' => 'HTTP 301/302 redirect to /checkout-v2',
            'actual' => 'HTTP 404 Not Found rendered by Nginx edge rule',
            'steps_to_replicate' => "1. Open a browser or curl session to https://www.plumbersstock.com/checkout.\n2. Do not follow any client-side links; request the legacy /checkout URL directly.\n3. Observe HTTP 404 Not Found instead of a 301/302 redirect to /checkout-v2.",
            'root_cause' => 'Missing legacy Nginx redirect rule after checkout-v2 cutover.',
            'recommended_fix' => 'Add a permanent 301 redirect in Nginx / edge config: `location = /checkout { return 301 /checkout-v2$is_args$args; }`, reload Nginx, and re-run `scripts/navigation-validate.ts`.',
            'screenshot_path' => 'images/qa-pilot/live-co002-checkout-404.svg',
            'severity' => 'Major',
            'ownership' => 'Edge / CDN / Nginx',
            'status' => 'Open',
            'cloudflare_flagged' => false,
            'sla_due_at' => now()->addHours(18),
        ]);

        QaDefect::query()->create([
            'qa_test_run_id' => $liveRun->id,
            'code' => 'NL146b / NL146',
            'title' => 'Account Info prefill guard clears saved phone number on PersonalInfo.tsx',
            'suite' => 'Checkout',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/checkout-v2',
            'http_status' => 200,
            'expected' => 'Returning customer contact details prefill cleanly from account profile',
            'actual' => 'Phone input resets to empty string on initial hydration',
            'steps_to_replicate' => "1. Sign in as a returning customer with a saved phone number.\n2. Add an item to cart and navigate to https://www.plumbersstock.com/checkout-v2.\n3. Observe the Personal Info section: the phone field briefly populates, then clears to empty.",
            'root_cause' => 'State effect in PersonalInfo.tsx overwrites hydrated profile value before auth session resolves.',
            'recommended_fix' => 'Guard the `useEffect` in `PersonalInfo.tsx` so it only initializes fields when `authStatus === "authenticated"` and does not overwrite non-empty user input. Add a Playwright regression test for returning-customer phone prefill.',
            'screenshot_path' => 'images/qa-pilot/nl146b-personal-info-prefill.svg',
            'severity' => 'Major',
            'ownership' => 'Frontend - PSLite',
            'status' => 'In Progress',
            'cloudflare_flagged' => false,
            'sla_due_at' => now()->addHours(14),
        ]);

        QaDefect::query()->create([
            'qa_test_run_id' => $liveRun->id,
            'code' => 'LIVE-CF403',
            'title' => 'Cloudflare Turnstile challenge triggered on headless checkout probe',
            'suite' => 'Checkout',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/checkout-v2',
            'http_status' => 403,
            'expected' => 'Checkout page loads in verified browser session',
            'actual' => 'HTTP 403 with header cf-mitigated: challenge on automated headless runner',
            'steps_to_replicate' => "1. Run the headless Playwright smoke suite against https://www.plumbersstock.com/checkout-v2.\n2. Inspect the initial document response headers.\n3. Observe HTTP 403 with `cf-mitigated: challenge` and Cloudflare Turnstile interstitial.",
            'root_cause' => 'Expected Cloudflare bot mitigation; requires manual standard-browser verification before treating as defect.',
            'recommended_fix' => 'Do not mark as a site crash. Verify `/checkout-v2` in a standard non-headless Chrome session, or whitelist the QA runner egress IP / Cloudflare WAF bypass header for scheduled Playwright runs.',
            'screenshot_path' => 'images/qa-pilot/live-cf403-turnstile.svg',
            'severity' => 'Minor',
            'ownership' => 'Edge / CDN / Nginx',
            'status' => 'Ready for Re-Test',
            'cloudflare_flagged' => true,
            'sla_due_at' => null,
        ]);

        QaDefect::query()->create([
            'qa_test_run_id' => $liveRun->id,
            'code' => 'LIVE-SRCH08',
            'title' => 'Zero-result search suggestion chip wraps unevenly on narrow mobile viewports',
            'suite' => 'Search',
            'environment' => 'live',
            'url' => 'https://www.plumbersstock.com/search?q=nonexistent-sku-9999',
            'http_status' => 200,
            'expected' => 'Suggested category links align in two even columns',
            'actual' => 'Last suggestion chip wraps onto a lone line with uneven right padding',
            'steps_to_replicate' => "1. Open https://www.plumbersstock.com/search?q=nonexistent-sku-9999.\n2. Resize the viewport to 375px wide (mobile).\n3. Scroll to the zero-result suggested categories and observe the last chip wrapping unevenly.",
            'root_cause' => 'Missing flex-wrap gap utility on zero-result container.',
            'recommended_fix' => 'Update the zero-result suggestion list container to `grid grid-cols-2 gap-2` with `truncate` on chip labels so mobile viewports (375px) render even rows without horizontal overflow.',
            'screenshot_path' => 'images/qa-pilot/live-srch08-zero-result.svg',
            'severity' => 'Minor',
            'ownership' => 'Frontend - PSLite',
            'status' => 'Open',
            'cloudflare_flagged' => false,
            'sla_due_at' => null,
        ]);

        QaSignOff::query()->create([
            'release_tag' => 'v2026.12.11-pslite',
            'environment' => 'live',
            'reviewer_name' => 'QA Lead',
            'decision' => 'CONDITIONAL',
            'checklist_json' => [
                'express_wallets' => true,
                'standard_checkout' => true,
                'freight_liftgate' => true,
                'cloudflare_browser' => true,
            ],
            'notes' => 'Express wallets (Google Pay, Apple Pay, PayPal) and Worldpay/Stripe verified in real Chrome session. Conditional pending /checkout redirect ETA.',
            'signed_at' => now()->subMinutes(15),
        ]);

        $milestones = [
            [1, 'Week 1 — Baseline & Tooling Freeze', 'Freeze the 7 deploy-check suites and Playwright smoke route catalog (e2e/smoke/routes.ts)', 'QA Lead', true],
            [1, 'Week 1 — Baseline & Tooling Freeze', 'Document & ticket known baseline defects (LIVE-CO002 / NL012, NL146b / NL146)', 'QA Tester', true],
            [1, 'Week 1 — Baseline & Tooling Freeze', 'Verify auto-generation of post-deployment-report-latest.pdf and failed-tests-latest.pdf', 'QA Lead', true],
            [2, 'Week 2 — Dev & Pre-Deploy Gate Integration', 'Execute full deploy-check on Dev before deploy and Live within 15 min after deploy', 'Release Manager', true],
            [2, 'Week 2 — Dev & Pre-Deploy Gate Integration', 'Enforce Go/No-Go checklist and attach PDF reports to each release card', 'QA Lead', false],
            [2, 'Week 2 — Dev & Pre-Deploy Gate Integration', 'Train QA, Support, and Engineering on failure PDF reports and STORE_BUSINESS_LOGIC.md', 'Product Owner', false],
            [3, 'Week 3 — Coverage Expansion', 'Add authenticated Playwright smoke tests for Account Overview, Orders, Address Book & Lists', 'QA Tester', false],
            [3, 'Week 3 — Coverage Expansion', 'Add no-cache ChunkLoadError / asset integrity checks post-deployment', 'Frontend - PSLite', false],
            [3, 'Week 3 — Coverage Expansion', 'Standardize manual checks for Express Checkout wallets and Worldpay/Stripe returns', 'QA Lead', false],
            [4, 'Week 4 — Pilot Review, KPI Audit & Full Rollout', 'Audit all 4 weeks of release reports against Pilot KPIs', 'QA Lead', false],
            [4, 'Week 4 — Pilot Review, KPI Audit & Full Rollout', 'Tune flaky checks and finalize Cloudflare bot-challenge handling rules', 'Engineering', false],
            [4, 'Week 4 — Pilot Review, KPI Audit & Full Rollout', 'Present Pilot Sign-Off Report & permanent QA SOP to Ecommerce Operations', 'Product Owner', false],
        ];

        foreach ($milestones as [$week, $weekTitle, $title, $owner, $done]) {
            QaPilotMilestone::query()->create([
                'week' => $week,
                'week_title' => $weekTitle,
                'title' => $title,
                'owner' => $owner,
                'completed' => $done,
                'completed_at' => $done ? now()->subDays(max(1, 5 - $week)) : null,
            ]);
        }

        // Keep reference variable clean
        unset($localRun);
    }

    private function seedReleaseManagementExtras(): void
    {
        $defectMetadata = [
            'LIVE-CO002 / NL012' => [
                'business_rule_id' => 'BR-NAV-012',
                'stack_trace' => "AssertionError: expected HTTP 301/302 redirect to /checkout-v2\n  at validateLegacyRedirect (scripts/navigation-validate.ts:84:15)\n  at runSuite (scripts/deploy-check.ts:212:9)\n  Response: HTTP 404 Not Found (server: nginx/edge)",
            ],
            'NL146b / NL146' => [
                'business_rule_id' => 'BR-CHK-001',
                'stack_trace' => "Error: expect(locator('input[name=\"phone\"]')).toHaveValue('801-555-0194')\n  Expected string: \"801-555-0194\"\n  Received string: \"\"\n  at PersonalInfo.tsx:118 (useEffect profile sync before authStatus === 'authenticated')",
            ],
            'LIVE-CF403' => [
                'business_rule_id' => 'BR-EDGE-403',
                'stack_trace' => "PlaywrightResponseWarning: HTTP 403 on https://www.plumbersstock.com/checkout-v2\n  Headers: cf-mitigated: challenge, server: cloudflare\n  Action: Routed to Manual Browser Verification Required bucket (excluded from crash gate).",
            ],
            'LIVE-SRCH08' => [
                'business_rule_id' => 'BR-SRCH-008',
                'stack_trace' => "LayoutAssertion: suggestion chip boundingBox.right (384px) exceeds viewport width (375px)\n  at e2e/smoke/search.spec.ts:62:11\n  Component: ZeroResultSuggestions.tsx (.flex-wrap container missing gap/grid)",
            ],
        ];

        foreach ($defectMetadata as $code => $meta) {
            $defect = QaDefect::query()->where('code', $code)->first();

            if ($defect && ($defect->business_rule_id === null || $defect->stack_trace === null)) {
                $defect->fill([
                    'business_rule_id' => $defect->business_rule_id ?? $meta['business_rule_id'],
                    'stack_trace' => $defect->stack_trace ?? $meta['stack_trace'],
                ])->save();
            }
        }

        if (! QaScheduledJob::query()->exists()) {
            QaScheduledJob::query()->create([
                'name' => 'Daily Live Production Smoke Check',
                'environment' => 'live',
                'runner_type' => 'deploy_check',
                'cache_mode' => 'normal',
                'cron_expression' => '0 8 * * *',
                'schedule_label' => 'Daily at 8:00 AM',
                'enabled' => true,
                'last_run_at' => now()->subHours(5),
                'next_run_at' => now()->addHours(19),
            ]);

            QaScheduledJob::query()->create([
                'name' => 'Post-Deploy No-Cache Chunk Integrity Check',
                'environment' => 'live',
                'runner_type' => 'chunk_check',
                'cache_mode' => 'no-cache',
                'cron_expression' => '*/30 * * * *',
                'schedule_label' => 'Every 30 min (Post-Deploy Window)',
                'enabled' => true,
                'last_run_at' => now()->subMinutes(22),
                'next_run_at' => now()->addMinutes(8),
            ]);

            QaScheduledJob::query()->create([
                'name' => 'Pre-Deploy Dev Regression Gate',
                'environment' => 'dev',
                'runner_type' => 'playwright_smoke',
                'cache_mode' => 'normal',
                'cron_expression' => '0 14 * * 1-5',
                'schedule_label' => 'Weekdays at 2:00 PM',
                'enabled' => false,
                'last_run_at' => now()->subDay(),
                'next_run_at' => null,
            ]);
        }

        if (! QaWebhookRule::query()->exists()) {
            QaWebhookRule::query()->create([
                'name' => '#qa-release-alerts (Slack)',
                'channel' => 'slack',
                'webhook_url' => 'https://hooks.slack.com/services/T00000000/B00000000/placeholder',
                'trigger_no_go' => true,
                'trigger_regression' => true,
                'trigger_pass_rate' => true,
                'trigger_scheduled_fail' => true,
                'enabled' => false,
                'last_status' => 'Configured (disabled until live URL set)',
            ]);

            QaWebhookRule::query()->create([
                'name' => 'Ecommerce Ops Release Channel (Teams)',
                'channel' => 'teams',
                'webhook_url' => 'https://outlook.office.com/webhook/placeholder',
                'trigger_no_go' => true,
                'trigger_regression' => false,
                'trigger_pass_rate' => true,
                'trigger_scheduled_fail' => false,
                'enabled' => false,
                'last_status' => 'Standby',
            ]);
        }

        if (! QaAuditLog::query()->exists()) {
            QaAuditLog::record(
                'QA Lead',
                'QA Engineer',
                'run.completed',
                'Completed Live Production deploy check (597/599 passed, 99.67%, CONDITIONAL)',
                'QaTestRun',
                null,
                'Cloudflare Turnstile challenge on /checkout-v2 separated into Manual Browser Verification Required.'
            );

            QaAuditLog::record(
                'QA Lead',
                'Ops Approver',
                'signoff.recorded',
                'Recorded CONDITIONAL release sign-off for v2026.12.11-pslite (live)',
                'QaSignOff',
                null,
                'Express wallets and Worldpay/Stripe verified in real Chrome session.'
            );

            QaAuditLog::record(
                'Frontend Engineer',
                'Developer',
                'defect.updated',
                'Updated NL146b / NL146 status to In Progress (BR-CHK-001)',
                'QaDefect',
                null,
                'Assigned to Frontend - PSLite; guarding PersonalInfo.tsx hydration effect.'
            );
        }
    }
}
