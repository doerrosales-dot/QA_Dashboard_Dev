<?php

namespace App\Services;

class QaKnownDefectCatalog
{
    /**
     * Known runner findings, keyed by defect code.
     *
     * @return array{
     *     title: string,
     *     suite: string,
     *     url: string,
     *     http_status: int|null,
     *     expected: string,
     *     actual: string,
     *     steps_to_replicate: string,
     *     root_cause: string,
     *     recommended_fix: string,
     *     business_rule_id: string,
     *     ownership: string,
     *     screenshot_path: string|null,
     *     stack_trace: string|null,
     *     cloudflare_flagged: bool
     * }|null
     */
    public static function find(string $code): ?array
    {
        $templates = self::templates();

        return $templates[$code] ?? null;
    }

    /**
     * @return array<string, array{
     *     title: string,
     *     suite: string,
     *     url: string,
     *     http_status: int|null,
     *     expected: string,
     *     actual: string,
     *     steps_to_replicate: string,
     *     root_cause: string,
     *     recommended_fix: string,
     *     business_rule_id: string,
     *     ownership: string,
     *     screenshot_path: string|null,
     *     stack_trace: string|null,
     *     cloudflare_flagged: bool
     * }>
     */
    private static function templates(): array
    {
        return [
            'LIVE-SRCH08' => [
                'title' => 'Facet filter count mismatches collection/color chips',
                'suite' => 'Search',
                'url' => 'https://www.plumbersstock.com/search',
                'http_status' => 200,
                'expected' => 'Collection and color facet counts match the visible chip totals.',
                'actual' => 'Facet filter count mismatches the collection/color chips on the search results page.',
                'steps_to_replicate' => "1. Open https://www.plumbersstock.com/search and run a keyword search that returns facet chips.\n2. Select a collection or color facet.\n3. Compare the facet count with the chip total rendered beside it.",
                'root_cause' => 'Facet aggregation and the chip renderer use different filtered product sets.',
                'recommended_fix' => 'Use one filtered product set for both the facet count and the collection/color chips, then re-run the Search deploy check.',
                'business_rule_id' => 'BR-SRCH-008',
                'ownership' => 'Frontend - PSLite',
                'screenshot_path' => null,
                'stack_trace' => null,
                'cloudflare_flagged' => false,
            ],
            'LIVE-CO002 / NL012' => [
                'title' => 'Legacy /checkout returns 404 instead of redirecting to /checkout-v2',
                'suite' => 'Checkout',
                'url' => 'https://www.plumbersstock.com/checkout',
                'http_status' => 404,
                'expected' => 'HTTP 301/302 redirect to /checkout-v2',
                'actual' => 'HTTP 404 Not Found rendered by Nginx edge rule',
                'steps_to_replicate' => "1. Open a browser or curl session to https://www.plumbersstock.com/checkout.\n2. Do not follow any client-side links; request the legacy /checkout URL directly.\n3. Observe HTTP 404 Not Found instead of a 301/302 redirect to /checkout-v2.",
                'root_cause' => 'Missing legacy Nginx redirect rule after checkout-v2 cutover.',
                'recommended_fix' => 'Add a permanent 301 redirect in Nginx / edge config: `location = /checkout { return 301 /checkout-v2$is_args$args; }`, reload Nginx, and re-run the deploy check.',
                'business_rule_id' => 'BR-NAV-012',
                'ownership' => 'Edge / CDN / Nginx',
                'screenshot_path' => 'images/qa-pilot/live-co002-checkout-404.svg',
                'stack_trace' => "AssertionError: expected HTTP 301/302 redirect to /checkout-v2\n  at validateLegacyRedirect (scripts/navigation-validate.ts:84:15)\n  at runSuite (scripts/deploy-check.ts:212:9)\n  Response: HTTP 404 Not Found (server: nginx/edge)",
                'cloudflare_flagged' => false,
            ],
            'NL146b / NL146' => [
                'title' => 'Express wallet shipping mismatch allows charge without address',
                'suite' => 'Checkout',
                'url' => 'https://www.plumbersstock.com/checkout-v2',
                'http_status' => 200,
                'expected' => 'Express checkout without shipping info must not charge.',
                'actual' => 'Express wallet shipping mismatch allows a charge before an address is collected.',
                'steps_to_replicate' => "1. Add an item to the cart on https://www.plumbersstock.com and open /checkout-v2.\n2. Choose an express wallet (Amazon Pay, Google Pay, Apple Pay, or PayPal) without entering a shipping address.\n3. Observe that payment can be submitted before shipping info is present.",
                'root_cause' => 'The express wallet payment path does not block submission when shipping info is missing.',
                'recommended_fix' => 'Require a validated shipping address before the express wallet create-order or payment call, and add a regression check for the empty-address case.',
                'business_rule_id' => 'BR-CHK-001',
                'ownership' => 'Frontend - PSLite',
                'screenshot_path' => null,
                'stack_trace' => null,
                'cloudflare_flagged' => false,
            ],
            'LIVE-CF403' => [
                'title' => 'Cloudflare Turnstile challenge triggered on headless checkout probe',
                'suite' => 'Checkout',
                'url' => 'https://www.plumbersstock.com/checkout-v2',
                'http_status' => 403,
                'expected' => 'Checkout page loads in a verified browser session.',
                'actual' => 'HTTP 403 with header cf-mitigated: challenge on the automated headless runner.',
                'steps_to_replicate' => "1. Run the headless runner against https://www.plumbersstock.com/checkout-v2.\n2. Inspect the initial document response headers.\n3. Observe HTTP 403 with `cf-mitigated: challenge` and the Cloudflare Turnstile interstitial.",
                'root_cause' => 'Expected Cloudflare bot mitigation; requires manual standard-browser verification before treating as a site defect.',
                'recommended_fix' => 'Do not mark this as a site crash. Verify /checkout-v2 in a standard non-headless Chrome session, or allow the QA runner egress IP through the Cloudflare WAF.',
                'business_rule_id' => 'BR-EDGE-403',
                'ownership' => 'Edge / CDN / Nginx',
                'screenshot_path' => 'images/qa-pilot/live-cf403-turnstile.svg',
                'stack_trace' => "PlaywrightResponseWarning: HTTP 403 on https://www.plumbersstock.com/checkout-v2\n  Headers: cf-mitigated: challenge, server: cloudflare\n  Action: Routed to Manual Browser Verification Required (excluded from the crash gate).",
                'cloudflare_flagged' => true,
            ],
        ];
    }
}
