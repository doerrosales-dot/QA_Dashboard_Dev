<section class="border border-line bg-panel px-5 py-5" aria-labelledby="alerts-heading">
    <h2 id="alerts-heading" class="font-serif text-2xl text-ink">Alerting &amp; Webhook Rules</h2>
    <p class="mt-1 text-xs text-muted">
        Configure Slack, Microsoft Teams, or generic JSON webhooks triggered on NO-GO release gates, new Critical/Major regressions, pass rate drops below 99.0%, or scheduled smoke failures.
    </p>

    <div class="mt-5 flex flex-col gap-3">
        @forelse ($webhooks as $rule)
            <div class="border border-line bg-paper p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium text-ink">{{ $rule->name }}</span>
                            <span class="border border-line bg-panel px-2 py-0.5 font-mono text-[11px] uppercase text-muted">{{ $rule->channel }}</span>
                            <span class="px-2 py-0.5 text-[11px] font-medium {{ $rule->enabled ? 'bg-fix-soft text-fix' : 'border border-line bg-panel text-muted' }}">
                                {{ $rule->enabled ? 'Enabled' : 'Disabled' }}
                            </span>
                        </div>
                        <p class="mt-1 break-all font-mono text-[11px] text-muted">{{ $rule->webhook_url }}</p>
                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px] text-muted">
                            @if ($rule->trigger_no_go)<span class="border border-line bg-panel px-2 py-0.5">NO-GO Gate</span>@endif
                            @if ($rule->trigger_regression)<span class="border border-line bg-panel px-2 py-0.5">Critical/Major Regression</span>@endif
                            @if ($rule->trigger_pass_rate)<span class="border border-line bg-panel px-2 py-0.5">Pass Rate &lt; 99.0%</span>@endif
                            @if ($rule->trigger_scheduled_fail)<span class="border border-line bg-panel px-2 py-0.5">Scheduled Run Failure</span>@endif
                        </div>
                        @if ($rule->last_status)
                            <p class="mt-2 text-[11px] text-muted">
                                Last status: <span class="text-ink">{{ $rule->last_status }}</span>
                                @if ($rule->last_triggered_at)
                                    · {{ \App\Support\ChinaTime::format($rule->last_triggered_at) }}
                                @endif
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('qa-pilot.webhooks.test', ['webhook' => $rule], false) }}">
                            @csrf
                            <button type="submit" class="cursor-pointer border border-ink bg-panel px-3 py-1.5 text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                                Send Test Alert
                            </button>
                        </form>
                        <form method="POST" action="{{ route('qa-pilot.webhooks.toggle', ['webhook' => $rule], false) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="cursor-pointer border border-line bg-panel px-3 py-1.5 text-xs text-ink transition hover:border-ink">
                                {{ $rule->enabled ? 'Disable' : 'Enable' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('qa-pilot.webhooks.destroy', ['webhook' => $rule], false) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer border border-line bg-panel px-3 py-1.5 text-xs text-warn transition hover:border-warn">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-xs text-muted">No webhook rules configured yet.</p>
        @endforelse
    </div>
</section>

<section class="border border-line bg-panel px-5 py-5" aria-labelledby="add-webhook-heading">
    <h3 id="add-webhook-heading" class="font-serif text-xl text-ink">Add Webhook Rule</h3>
    <form method="POST" action="{{ route('qa-pilot.webhooks.store', absolute: false) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
        @csrf
        <div>
            <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Rule Name</label>
            <input type="text" name="name" required placeholder="e.g. #qa-alerts (Slack)" class="mt-1 w-full border border-line bg-paper px-2.5 py-1.5 text-xs text-ink">
        </div>
        <div>
            <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Channel</label>
            <select name="channel" class="mt-1 w-full border border-line bg-paper px-2.5 py-1.5 text-xs text-ink">
                @foreach (\App\Models\QaWebhookRule::CHANNELS as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="block text-[11px] uppercase tracking-[0.12em] text-muted">Webhook URL</label>
            <input type="url" name="webhook_url" required placeholder="https://hooks.slack.com/services/..." class="mt-1 w-full border border-line bg-paper px-2.5 py-1.5 font-mono text-xs text-ink">
        </div>
        <div class="flex flex-wrap gap-4 sm:col-span-2 text-xs text-ink">
            <label class="flex items-center gap-1.5"><input type="checkbox" name="trigger_no_go" value="1" checked> Any NO-GO gate</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" name="trigger_regression" value="1" checked> New Critical/Major regression</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" name="trigger_pass_rate" value="1" checked> Pass rate &lt; 99.0%</label>
            <label class="flex items-center gap-1.5"><input type="checkbox" name="trigger_scheduled_fail" value="1" checked> Scheduled smoke failure</label>
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="cursor-pointer border border-ink bg-paper px-4 py-2 text-xs font-medium text-ink transition hover:bg-ink hover:text-paper">
                Save Webhook Rule
            </button>
        </div>
    </form>
</section>
