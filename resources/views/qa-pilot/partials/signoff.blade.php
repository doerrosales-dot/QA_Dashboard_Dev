<section class="border border-line bg-panel px-5 py-5" aria-labelledby="signoff-heading">
    <h2 id="signoff-heading" class="font-serif text-2xl text-ink">Manual Release Sign-Off Checklist</h2>
    <p class="mt-1 text-sm text-muted">Record real-browser verification for payment windows, Express Checkout wallets, freight prompts, and Cloudflare-verified sessions.</p>

    <form method="POST" action="{{ route('qa-pilot.sign-offs.store', absolute: false) }}" class="mt-5 flex flex-col gap-4">
        @csrf

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Release Tag</label>
                <input type="text" name="release_tag" required value="v{{ now()->format('Y.m.d') }}-pslite" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm text-ink">
            </div>
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Environment</label>
                <select name="environment" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm text-ink">
                    <option value="live_www">Live (www)</option>
                    <option value="live">Live (internal)</option>
                    <option value="dev">Dev / Staging</option>
                </select>
            </div>
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Reviewer Name</label>
                <input type="text" name="reviewer_name" required placeholder="e.g. QA Lead" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm text-ink">
            </div>
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Approver Role</label>
                <select name="reviewer_role" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm text-ink">
                    <option value="QA Engineer">QA Engineer</option>
                    <option value="Developer">Developer</option>
                    <option value="Ops Approver">Ops Approver</option>
                </select>
            </div>
        </div>

        <fieldset class="border border-line bg-paper p-4">
            <legend class="px-1 text-xs font-medium uppercase tracking-[0.14em] text-muted">Real-Browser Verification Items</legend>
            <div class="mt-2 flex flex-col gap-2.5 text-sm text-ink">
                <label class="flex items-start gap-2.5">
                    <input type="checkbox" name="express_wallets" value="1" class="mt-1">
                    <span><strong>Express Checkout wallets:</strong> Google Pay, Apple Pay, Amazon Pay, Link, and PayPal launch cleanly and return valid shipping/payment states.</span>
                </label>
                <label class="flex items-start gap-2.5">
                    <input type="checkbox" name="standard_checkout" value="1" class="mt-1">
                    <span><strong>Standard Checkout:</strong> Worldpay Card + Stripe More ways to pay (Affirm, Cash App Pay, Crypto) verified without duplicate charge risk.</span>
                </label>
                <label class="flex items-start gap-2.5">
                    <input type="checkbox" name="freight_liftgate" value="1" class="mt-1">
                    <span><strong>Freight residential &amp; liftgate prompts:</strong> Oversized items trigger freight quotes and liftgate selection accurately.</span>
                </label>
                <label class="flex items-start gap-2.5">
                    <input type="checkbox" name="cloudflare_browser" value="1" class="mt-1">
                    <span><strong>Cloudflare-verified browser session:</strong> Confirmed Turnstile/WAF does not block real human shoppers on checkout or login.</span>
                </label>
            </div>
        </fieldset>

        <div class="grid gap-3 sm:grid-cols-[12rem_minmax(0,1fr)]">
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Release Decision</label>
                <select name="decision" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm font-medium text-ink">
                    <option value="GO">GO</option>
                    <option value="CONDITIONAL">CONDITIONAL</option>
                    <option value="NO-GO">NO-GO</option>
                </select>
            </div>
            <div>
                <label class="block text-xs uppercase tracking-[0.14em] text-muted">Notes / Fix ETA</label>
                <input type="text" name="notes" placeholder="Optional sign-off notes or conditional ETA" class="mt-1 w-full border border-line bg-paper px-3 py-2 text-sm text-ink">
            </div>
        </div>

        <div>
            <button type="submit" class="border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper">Record Release Sign-Off</button>
        </div>
    </form>
</section>

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="signoff-history-heading">
    <h2 id="signoff-history-heading" class="font-serif text-xl text-ink">Sign-Off History</h2>
    <div class="mt-4 flex flex-col gap-3">
        @foreach ($signOffs as $signOff)
            <div class="border border-line bg-paper p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono font-semibold text-ink">{{ $signOff->release_tag }}</span>
                        <span class="ml-2 text-xs uppercase text-muted">{{ $signOff->environment }}</span>
                    </div>
                    <span class="font-mono text-xs font-semibold {{ $signOff->decision === 'NO-GO' ? 'text-warn' : ($signOff->decision === 'CONDITIONAL' ? 'text-bug' : 'text-fix') }}">
                        {{ $signOff->decision }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-muted">
                    Signed by <strong class="text-ink">{{ $signOff->reviewer_name }}</strong> · {{ \App\Support\ChinaTime::format($signOff->signed_at) }}
                </p>
                @if ($signOff->notes)
                    <p class="mt-2 text-xs leading-5 text-ink/90">{{ $signOff->notes }}</p>
                @endif
            </div>
        @endforeach
    </div>
</section>

{{-- Immutable Audit Trail --}}
<section class="border border-line bg-panel px-5 py-5" aria-labelledby="audit-heading">
    <h2 id="audit-heading" class="font-serif text-xl text-ink">Immutable Audit Trail</h2>
    <p class="mt-1 text-xs text-muted">Chronological record of test runs, defect triage updates, Trello report copies, release sign-offs, and alert/schedule changes.</p>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-line bg-panel text-[11px] uppercase tracking-[0.12em] text-muted">
                <tr>
                    <th class="px-3 py-2">Timestamp</th>
                    <th class="px-3 py-2">Actor</th>
                    <th class="px-3 py-2">Role</th>
                    <th class="px-3 py-2">Action</th>
                    <th class="px-3 py-2">Summary</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($auditLogs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2 text-muted">{{ \App\Support\ChinaTime::format($log->created_at) }}</td>
                        <td class="px-3 py-2 font-medium text-ink">{{ $log->actor_name }}</td>
                        <td class="px-3 py-2 text-muted">{{ $log->actor_role }}</td>
                        <td class="px-3 py-2 font-mono text-[11px] text-muted">{{ $log->action }}</td>
                        <td class="px-3 py-2 text-ink">{{ $log->summary }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-4 text-center text-muted">No audit events recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
