<section class="border border-line bg-panel px-5 py-6 sm:px-6" aria-labelledby="sop-heading">
    <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">QA-PS-001 · Version 1.0 · 11 Dec 2026</p>
    <h2 id="sop-heading" class="mt-1 font-serif text-2xl text-ink">5-Layer QA Pipeline &amp; Release Gate SOP</h2>
    <p class="mt-2 text-sm leading-6 text-muted">
        Reference summary for PlumbersStock Lite (PSLite — <code class="text-ink">https://www.plumbersstock.com</code>).
    </p>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-line text-xs uppercase tracking-[0.14em] text-muted">
                    <th class="py-2 pr-4 font-medium">Layer</th>
                    <th class="py-2 pr-4 font-medium">Scope</th>
                    <th class="py-2 pr-4 font-medium">Tooling / Scripts</th>
                    <th class="py-2 font-medium">Cadence</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line align-top">
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-ink">1. Static &amp; Unit</td>
                    <td class="py-2.5 pr-4 text-muted">Type safety, linting, buy-box/pricing helpers</td>
                    <td class="py-2.5 pr-4 font-mono text-xs text-muted">TypeScript, ESLint, Vitest</td>
                    <td class="py-2.5 text-muted">Every PR / commit</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-ink">2. Automated Deploy-Check</td>
                    <td class="py-2.5 pr-4 text-muted">7 suites ({{ \App\Services\QaDeployCheckPlan::assertionLabel() }} + edge cases): Login, Registration, Search, Category, Checkout, Orders, Navigation</td>
                    <td class="py-2.5 pr-4 font-mono text-xs text-muted">scripts/qa-deploy-check.ts</td>
                    <td class="py-2.5 text-muted">Pre-deploy (Dev) &amp; Post-deploy (Live)</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-ink">3. Playwright E2E Smoke</td>
                    <td class="py-2.5 pr-4 text-muted">HTTP health, ChunkLoadError, soft-404s, header/nav/footer crawl</td>
                    <td class="py-2.5 pr-4 font-mono text-xs text-muted">e2e/smoke/site-pages.spec.ts</td>
                    <td class="py-2.5 text-muted">Post-deploy &amp; daily</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-ink">4. Automated Reporting</td>
                    <td class="py-2.5 pr-4 text-muted">Post-Deployment PDF + Failed Tests PDF + Trello summary</td>
                    <td class="py-2.5 pr-4 font-mono text-xs text-muted">scripts/compile-failed-tests-pdf.ts</td>
                    <td class="py-2.5 text-muted">After every deploy-check</td>
                </tr>
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-ink">5. Manual Exploratory Sign-Off</td>
                    <td class="py-2.5 pr-4 text-muted">Worldpay, Stripe wallets, Express Checkout, Freight liftgate, Cloudflare sessions</td>
                    <td class="py-2.5 pr-4 font-mono text-xs text-muted">docs/STORE_BUSINESS_LOGIC.md</td>
                    <td class="py-2.5 text-muted">Every production release</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
