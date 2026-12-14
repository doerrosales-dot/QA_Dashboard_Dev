<?php

namespace Database\Seeders;

use App\Models\QaBugReport;
use App\Models\QaBugReportRecipient;
use Illuminate\Database\Seeder;

class QaBugReportSeeder extends Seeder
{
    public function run(): void
    {
        if (QaBugReport::query()->exists()) {
            return;
        }

        $samples = [
            [
                'test_case_id' => 'TC-PROSTOCK-AUTH-001',
                'module_feature' => 'Authentication / ProStock Access Control',
                'description' => 'Logged-out users can still access the ProStock flow after logout.',
                'status' => 'Failed',
                'page_link' => "https://www.plumbersstock.com/prostock/\nhttps://www.plumbersstock.com/prostock/intro",
                'test_procedure' => "1. Log in to PlumbersStock with a valid account.\n2. Log out from the account.\n3. Navigate to ProStock using the footer For the Pros link or manually enter https://www.plumbersstock.com/prostock/.\n4. Click the Start Saving Money Now button.",
                'expected_result' => 'After logout, the user session should be invalidated. Accessing ProStock or clicking Start Saving Money Now should redirect the user to the Login/Register page.',
                'actual_result' => 'After logout, the ProStock page still opens, and clicking Start Saving Money Now allows the page to proceed instead of redirecting to the Login/Register page.',
                'conclusion' => 'Defect confirmed. Logged-out users can still access the ProStock flow, indicating missing or improper authentication/session validation after logout.',
                'environment' => 'Live',
                'tester' => 'Doer',
                'test_date' => '2026-12-11',
                'remarks' => 'Possible causes: incomplete session invalidation, cached auth state, or missing authorization check on ProStock page/button flow.',
            ],
            [
                'test_case_id' => 'TC_HDR_001',
                'module_feature' => 'Header / Logo Navigation',
                'description' => 'ProStock header/logo does not redirect to the PlumbersStock homepage.',
                'status' => 'Failed',
                'page_link' => 'http://dev.lite.plumbersstock.com/prostock',
                'test_procedure' => "1. Open the ProStock page.\n2. Click the page header/logo (ProStock).\n3. Observe whether it redirects to the PlumbersStock page.\n4. Verify in DevTools Elements and Network tabs.",
                'expected_result' => 'Clicking the page header/logo should redirect the user to the PlumbersStock page/homepage.',
                'actual_result' => 'Clicking the header/logo keeps the user on the same page (/prostock). DevTools Elements shows the logo link is set to href="/prostock".',
                'conclusion' => 'Defect confirmed. Header/logo navigation is incorrectly configured and does not redirect to the intended PlumbersStock page.',
                'environment' => 'Dev',
                'tester' => 'Doer',
                'test_date' => '2026-12-13',
                'remarks' => 'Likely root cause: logo anchor is pointing to /prostock instead of the intended PlumbersStock destination URL.',
            ],
            [
                'test_case_id' => 'TC_CAT_001',
                'module_feature' => 'Product Category Pages / Category Navigation / Front-End Rendering',
                'description' => 'Users attempting to access product category pages see an application error instead of category listings.',
                'status' => 'Failed',
                'page_link' => "https://www.plumbersstock.com/plumbing.html\nhttps://www.plumbersstock.com/parts.html\nhttps://www.plumbersstock.com/lawn-garden.html",
                'test_procedure' => "1. Open the website in Google Chrome browser.\n2. Navigate directly to a product category page URL.\n3. Observe the page behavior.\n4. Open browser DevTools Console.\n5. Review page errors and warnings generated during page load.",
                'expected_result' => 'The selected product category page should load successfully and display the relevant category content without application errors.',
                'actual_result' => 'The category page fails to load and displays: “Application error: a client-side exception has occurred while loading www.plumbersstock.com.”',
                'conclusion' => 'Product category pages are currently broken and inaccessible due to a front-end rendering/application error.',
                'environment' => 'Live',
                'tester' => 'Doer',
                'test_date' => '2026-12-12',
                'remarks' => 'Critical',
            ],
        ];

        foreach ($samples as $sample) {
            QaBugReport::query()->create($sample);
        }

        if (! QaBugReportRecipient::query()->exists()) {
            QaBugReportRecipient::query()->create([
                'email' => 'qa-lead@example.com',
                'name' => 'QA Lead',
                'active' => true,
            ]);
        }
    }
}
