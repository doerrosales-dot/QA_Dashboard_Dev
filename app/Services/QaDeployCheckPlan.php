<?php

namespace App\Services;

class QaDeployCheckPlan
{
    /**
     * Full Deploy Check catalog for `pnpm run test:deploy`.
     *
     * @return list<array{
     *     name: string,
     *     total: int,
     *     cases: list<string>,
     *     edge_cases: list<string>,
     *     live_failures: list<array{case: string, severity: string, code: string}>
     * }>
     */
    public static function catalog(): array
    {
        return [
            [
                'name' => 'Login',
                'total' => 72,
                'cases' => [
                    'Valid credentials open the account desk',
                    'Invalid password shows inline error without session cookie',
                    'Empty email/password are blocked client-side and server-side',
                    'Locked account returns a clear retry message',
                    'Logout clears auth cookies and redirects to /login',
                    'Remember-me restores session after browser restart',
                    'CSRF mismatch on login POST is rejected',
                    'Return URL after login stays on the original product page',
                ],
                'edge_cases' => [
                    'Expired session mid-cart recovers to login then returns to cart',
                    'ProStock access is denied after logout (no residual auth)',
                    'Concurrent login from a second device invalidates the older token',
                    'Password with leading/trailing spaces is trimmed before auth',
                    'Turnstile challenge on login is flagged for manual browser verify',
                ],
                'live_failures' => [],
            ],
            [
                'name' => 'Registration',
                'total' => 60,
                'cases' => [
                    'New account creates a verified customer profile',
                    'Duplicate email is rejected with a recoverable error',
                    'Weak password fails complexity rules',
                    'Required trade answers must be non-empty',
                    'Spam/gibberish registration answers are blocked',
                    'Staff-reviewed noisy answers are allowed through',
                    'Welcome email is queued after successful signup',
                    'Registration form preserves field values after validation errors',
                ],
                'edge_cases' => [
                    'HTML entities in company name are decoded safely',
                    'International phone formats normalize before save',
                    'Double-submit does not create two accounts',
                    'Disposable email domains are rejected when configured',
                ],
                'live_failures' => [],
            ],
            [
                'name' => 'Search',
                'total' => 110,
                'cases' => [
                    'Keyword search returns ranked product hits',
                    'Empty query shows guided empty state',
                    'SKU exact match surfaces the PDP first',
                    'Brand facet narrows results without dropping tracking params',
                    'Price sort asc/desc keeps call-for-pricing after sellable items',
                    'No-results query suggests category browse links',
                    'SearchWithin refines an existing result set',
                    'Pagination preserves query + facets across pages',
                ],
                'edge_cases' => [
                    'gclid/utm params never become facet filters',
                    'Mixed-case GCLID values survive canonicalization',
                    'Special characters in query are escaped for Unbxd',
                    'Zero-price placeholders sort after real prices',
                    'Stale facet URL canonicalizes without losing ads params',
                ],
                'live_failures' => [
                    [
                        'case' => 'Facet filter count mismatches collection/color chips',
                        'severity' => 'minor',
                        'code' => 'LIVE-SRCH08',
                    ],
                ],
            ],
            [
                'name' => 'Category',
                'total' => 96,
                'cases' => [
                    'Category PLP loads with product grid and facets',
                    'Page 1 omits the page query param',
                    'Page 2+ appends ?page=N correctly',
                    'Facet selections update the URL in kebab-case',
                    'Clearing facets restores the base category URL',
                    'Unavailable products are not add-to-cartable',
                    'Subcategory cards deep-link to the correct listing',
                    'Breadcrumbs match the assigned category hierarchy',
                ],
                'edge_cases' => [
                    'Last-category cookie is ignored when id is invalid',
                    'Leaving catalog for /cart clears last-category memory',
                    'Leaving catalog for /checkout-v2 clears last-category memory',
                    'Unbxd sellable vs off-price filters stay partitioned',
                    'Hydrated pagination links remain crawlable anchors',
                ],
                'live_failures' => [],
            ],
            [
                'name' => 'Checkout',
                'total' => 150,
                'cases' => [
                    'Guest checkout creates an order intent',
                    'Logged-in checkout reuses saved addresses',
                    'Shipping options render for mixed warehouses',
                    'Route insurance clamps between $1.95 and $50',
                    'Express wallets label Amazon/Google/Apple Pay correctly',
                    'Stripe payment intent completes the order',
                    'PayPal create-order returns a valid approval URL',
                    'PO number and delivery instructions persist on the order',
                    'Complete page shows order id after success',
                    'Cart clears after a placed order',
                ],
                'edge_cases' => [
                    'HTTP 410 expired order intent recovers without charging again',
                    'HTTP 401 mid-checkout forces re-login then resume',
                    'Inventory shortfall surfaces structured item-level errors',
                    'Legacy /checkout expects 301 to /checkout-v2',
                    'Freight/liftgate SKUs require freight shipping selection',
                    'Express checkout without shipping info must not charge',
                    'Stripe cancel does not leave a paid orphan order',
                ],
                'live_failures' => [
                    [
                        'case' => 'Legacy /checkout returns 404 instead of redirecting to /checkout-v2',
                        'severity' => 'major',
                        'code' => 'LIVE-CO002 / NL012',
                    ],
                    [
                        'case' => 'Express wallet shipping mismatch allows charge without address',
                        'severity' => 'major',
                        'code' => 'NL146b / NL146',
                    ],
                ],
            ],
            [
                'name' => 'Orders',
                'total' => 88,
                'cases' => [
                    'Order history lists recent purchases newest-first',
                    'Order detail shows line items, totals, and payment method',
                    'Guest order summary link from complete page works once',
                    'Pagination on order history advances pages',
                    'Refunded orders do not appear as shipped for reviews',
                    'Lead days prefer shipping.leadDays over buying-option leadtime',
                    'Wallet labels render on order rows',
                    'Tracking link opens carrier status when present',
                ],
                'edge_cases' => [
                    'Expired guest order token shows a safe recovery message',
                    'Login-required API errors redirect to /login with return URL',
                    'Missing lead days fall back to primary buying option',
                    'Zero/negative lead days are treated as unknown',
                ],
                'live_failures' => [],
            ],
            [
                'name' => 'Navigation',
                'total' => 105,
                'cases' => [
                    'Primary mega-menu opens and closes without sticking',
                    'Header logo routes to the PlumbersStock homepage',
                    'Footer For the Pros reaches ProStock intro',
                    'Contact Us and Support links resolve',
                    'Account dropdown shows Login/Register when logged out',
                    'Mobile header logo does not truncate into controls',
                    'Brand nav links land on brand category listings',
                    'CMS absolute plumbersstock.com links rewrite to NEXT_PUBLIC_DOMAIN',
                ],
                'edge_cases' => [
                    'images.plumbersstock.com assets are not rewritten',
                    'Auth/cart/account paths clear last-category cookies',
                    'ProStock logo must not keep users on /prostock after click-home',
                    'Missing NEXT_PUBLIC_DOMAIN leaves CMS HTML unchanged',
                    'Recursive returnUrl loops on Coming Soon login are blocked',
                ],
                'live_failures' => [],
            ],
        ];
    }

    /**
     * @return list<array{
     *     name: string,
     *     total: int,
     *     failed: int,
     *     cases: list<string>,
     *     edge_cases: list<string>,
     *     failures: list<array{case: string, severity: string, code: string}>
     * }>
     */
    public static function planFor(string $environment): array
    {
        $applyLiveFailures = in_array($environment, ['live', 'live_www'], true);

        return array_map(function (array $suite) use ($applyLiveFailures): array {
            $failures = $applyLiveFailures ? $suite['live_failures'] : [];

            return [
                'name' => $suite['name'],
                'total' => $suite['total'],
                'failed' => count($failures),
                'cases' => $suite['cases'],
                'edge_cases' => $suite['edge_cases'],
                'failures' => $failures,
            ];
        }, self::catalog());
    }

    /**
     * @return array{total: int, suites: int, failed: int, passed: int}
     */
    public static function totals(string $environment = 'local'): array
    {
        $plan = self::planFor($environment);
        $total = array_sum(array_column($plan, 'total'));
        $failed = array_sum(array_column($plan, 'failed'));

        return [
            'total' => $total,
            'suites' => count($plan),
            'failed' => $failed,
            'passed' => $total - $failed,
        ];
    }

    /**
     * @param  list<array{name: string, total: int, failed: int, cases: list<string>, edge_cases: list<string>, failures: list<array{case: string, severity: string, code: string}>}>  $plan
     * @return list<array{name: string, total: int, passed: int, failed: int, duration: int, status: string}>
     */
    public static function suiteResults(array $plan, bool $liveStyleDurations = false): array
    {
        $results = [];

        foreach ($plan as $index => $suite) {
            $failed = $suite['failed'];
            $passed = $suite['total'] - $failed;
            $hasMajor = collect($suite['failures'])->contains(
                fn (array $failure): bool => $failure['severity'] === 'major'
            );

            $results[] = [
                'name' => $suite['name'],
                'total' => $suite['total'],
                'passed' => $passed,
                'failed' => $failed,
                'duration' => $liveStyleDurations ? (14 + ($index * 4)) : (10 + ($index * 2)),
                'status' => $failed === 0 ? 'passed' : ($hasMajor ? 'major' : 'minor'),
            ];
        }

        return $results;
    }

    public static function assertionLabel(): string
    {
        return '~'.number_format(self::totals('local')['total']).' assertions';
    }
}
