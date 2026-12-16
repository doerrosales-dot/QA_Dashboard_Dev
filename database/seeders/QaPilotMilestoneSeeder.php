<?php

namespace Database\Seeders;

use App\Models\QaPilotMilestone;
use Illuminate\Database\Seeder;

class QaPilotMilestoneSeeder extends Seeder
{
    public function run(): void
    {
        if (QaPilotMilestone::query()->exists()) {
            return;
        }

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
    }
}
