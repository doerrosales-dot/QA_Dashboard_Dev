@extends('layouts.ledger')

@section('title', 'Bug Reports')

@section('content')
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 px-4 py-5 sm:px-6 md:flex-row md:items-end md:justify-between">
            <div class="flex max-w-xl items-start gap-4">
                <a href="{{ route('cards.index', absolute: false) }}" class="shrink-0" aria-label="QA Dashboard home">
                    <img
                        src="{{ asset('images/bug-ledger-mark.svg') }}"
                        alt=""
                        width="56"
                        height="56"
                        class="h-14 w-14"
                    >
                </a>
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA Report Tracking Table</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        Log bug reports in the Excel tracking format and email selected reports to your recipient list.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm text-muted">{{ $counts['total'] }} reports · {{ $counts['unsent'] }} unsent</p>
                <form method="POST" action="{{ route('logout', absolute: false) }}">
                    @csrf
                    <button
                        type="submit"
                        class="border border-line bg-panel px-3 py-1.5 text-sm text-muted transition hover:border-ink/30 hover:text-ink"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </div>
        @include('partials.nav')
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @if (session('status'))
            <div class="border border-line bg-panel px-4 py-3 text-sm text-ink" role="status">
                {{ session('status') }}
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Bug report summary">
            <div class="border border-line bg-panel px-4 py-4">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Total Reports</p>
                <p class="mt-2 font-serif text-3xl text-ink">{{ $counts['total'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-4">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Failed</p>
                <p class="mt-2 font-serif text-3xl text-bug">{{ $counts['failed'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-4">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Unsent</p>
                <p class="mt-2 font-serif text-3xl text-ink">{{ $counts['unsent'] }}</p>
            </div>
            <div class="border border-line bg-panel px-4 py-4">
                <p class="text-[11px] uppercase tracking-[0.14em] text-muted">Active Recipients</p>
                <p class="mt-2 font-serif text-3xl text-ink">{{ $counts['recipients'] }}</p>
            </div>
        </section>

        <section id="recipients" class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="recipients-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Email Delivery</p>
                    <h2 id="recipients-heading" class="font-serif text-2xl text-ink">Recipient List</h2>
                    <p class="mt-1 text-sm text-muted">Save the emails that should receive selected bug reports.</p>
                    @if (config('mail.default') === 'log')
                        <p class="mt-2 border border-bug/30 bg-bug-soft px-3 py-2 text-xs text-bug">
                            Mailer is <code>log</code> — Send Bug Reports writes to <code>storage/logs/laravel.log</code> and will not appear in a real inbox until SMTP is configured in <code>.env</code>.
                        </p>
                    @endif
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('bug-reports.recipients.store', absolute: false) }}"
                class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_auto] sm:items-end"
            >
                @csrf
                <div class="flex flex-col gap-1">
                    <label for="recipient-email" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Email</label>
                    <input
                        id="recipient-email"
                        name="email"
                        type="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="name@company.com"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                    @error('email')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="recipient-name" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Name (optional)</label>
                    <input
                        id="recipient-name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        maxlength="120"
                        placeholder="Recipient name"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                    >
                </div>
                <button
                    type="submit"
                    class="border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper transition hover:bg-transparent hover:text-ink"
                >
                    Add Email
                </button>
            </form>

            <div class="mt-4 flex flex-col gap-2">
                @forelse ($recipients as $recipient)
                    <div class="flex flex-wrap items-center justify-between gap-3 border border-line bg-paper px-3 py-2.5 text-sm">
                        <div>
                            <p class="font-medium text-ink">{{ $recipient->email }}</p>
                            @if ($recipient->name)
                                <p class="text-xs text-muted">{{ $recipient->name }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('bug-reports.recipients.destroy', $recipient, absolute: false) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer border border-line bg-panel px-2.5 py-1 text-xs text-muted transition hover:border-warn hover:text-warn">
                                Remove
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="border border-dashed border-line bg-paper px-4 py-6 text-sm text-muted">No recipients yet. Add emails above before sending reports.</p>
                @endforelse
            </div>
        </section>

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="new-report-heading">
            <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">QA Report Tracking Table</p>
            <h2 id="new-report-heading" class="font-serif text-2xl text-ink">New Bug Report</h2>
            <p class="mt-1 text-sm text-muted">Fields match the Excel sheet: Test Case ID, Module/Feature, Description, Status, Page Link, Test Procedure, Expected/Actual Result, Conclusion, Environment, Tester, Test Date, and Remarks.</p>

            <form method="POST" action="{{ route('bug-reports.store', absolute: false) }}" class="mt-5 grid gap-3 md:grid-cols-2">
                @csrf
                <div class="flex flex-col gap-1">
                    <label for="test_case_id" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Test Case ID</label>
                    <input id="test_case_id" name="test_case_id" required value="{{ old('test_case_id') }}" class="border border-line bg-paper px-3 py-2 font-mono text-sm text-ink" placeholder="TC-PROSTOCK-AUTH-001">
                    @error('test_case_id') <p class="text-xs text-warn">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1">
                    <label for="module_feature" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Module / Feature</label>
                    <input id="module_feature" name="module_feature" required value="{{ old('module_feature') }}" class="border border-line bg-paper px-3 py-2 text-sm text-ink" placeholder="Authentication / Session Management">
                    @error('module_feature') <p class="text-xs text-warn">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label for="description" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Description</label>
                    <textarea id="description" name="description" rows="3" class="border border-line bg-paper px-3 py-2 text-sm text-ink">{{ old('description') }}</textarea>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="status" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Status</label>
                    <select id="status" name="status" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption }}" @selected(old('status', 'Failed') === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="environment" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Environment</label>
                    <input id="environment" name="environment" value="{{ old('environment', 'Live') }}" class="border border-line bg-paper px-3 py-2 text-sm text-ink" placeholder="Live, Dev">
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label for="page_link" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Page Link</label>
                    <textarea id="page_link" name="page_link" rows="2" class="border border-line bg-paper px-3 py-2 font-mono text-xs text-ink" placeholder="https://www.plumbersstock.com/...">{{ old('page_link') }}</textarea>
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label for="test_procedure" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Test Procedure</label>
                    <textarea id="test_procedure" name="test_procedure" rows="4" class="border border-line bg-paper px-3 py-2 text-sm text-ink" placeholder="1. ...&#10;2. ...">{{ old('test_procedure') }}</textarea>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="expected_result" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Expected Result</label>
                    <textarea id="expected_result" name="expected_result" rows="4" class="border border-line bg-paper px-3 py-2 text-sm text-ink">{{ old('expected_result') }}</textarea>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="actual_result" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Actual Result</label>
                    <textarea id="actual_result" name="actual_result" rows="4" class="border border-line bg-paper px-3 py-2 text-sm text-ink">{{ old('actual_result') }}</textarea>
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label for="conclusion" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Conclusion</label>
                    <textarea id="conclusion" name="conclusion" rows="3" class="border border-line bg-paper px-3 py-2 text-sm text-ink">{{ old('conclusion') }}</textarea>
                </div>
                <div class="flex flex-col gap-1">
                    <label for="tester" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Tester</label>
                    <input id="tester" name="tester" value="{{ old('tester', 'Doer') }}" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
                </div>
                <div class="flex flex-col gap-1">
                    <label for="test_date" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Test Date</label>
                    <input id="test_date" name="test_date" type="date" value="{{ old('test_date', now()->toDateString()) }}" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
                </div>
                <div class="flex flex-col gap-1 md:col-span-2">
                    <label for="remarks" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Remarks</label>
                    <textarea id="remarks" name="remarks" rows="3" class="border border-line bg-paper px-3 py-2 text-sm text-ink">{{ old('remarks') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper transition hover:bg-transparent hover:text-ink">
                        Save Bug Report
                    </button>
                </div>
            </form>
        </section>

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="reports-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Tracking Table</p>
                    <h2 id="reports-heading" class="font-serif text-2xl text-ink">Saved Bug Reports</h2>
                </div>
            </div>

            <form method="GET" action="{{ route('bug-reports.index', absolute: false) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)_auto]">
                <input
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Search test case ID, module, description..."
                    class="border border-line bg-paper px-3 py-2 text-sm text-ink"
                >
                <select name="status" class="border border-line bg-paper px-3 py-2 text-sm text-ink">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>{{ $statusOption }}</option>
                    @endforeach
                </select>
                <button type="submit" class="border border-line bg-paper px-4 py-2 text-sm text-ink transition hover:border-ink">Filter</button>
            </form>

            <div class="mt-5 border border-line bg-paper p-4">
                <form
                    id="send-bug-reports-form"
                    method="POST"
                    action="{{ route('bug-reports.send', absolute: false) }}"
                >
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Send Selected Reports</p>
                            <p class="mt-1 text-sm text-muted">Choose reports and recipients, then click Send Bug Reports.</p>
                        </div>
                        <button
                            type="submit"
                            class="border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper transition hover:bg-transparent hover:text-ink"
                        >
                            Send Bug Reports
                        </button>
                    </div>

                    @error('report_ids')
                        <p class="mt-2 text-xs text-warn">{{ $message }}</p>
                    @enderror
                    @error('recipient_ids')
                        <p class="mt-2 text-xs text-warn">{{ $message }}</p>
                    @enderror

                    <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @forelse ($recipients->where('active', true) as $recipient)
                            <label class="flex cursor-pointer items-center gap-2 border border-line bg-panel px-3 py-2 text-xs text-ink">
                                <input type="checkbox" name="recipient_ids[]" value="{{ $recipient->id }}" class="accent-ink">
                                <span>{{ $recipient->email }}</span>
                            </label>
                        @empty
                            <p class="text-xs text-muted sm:col-span-2 lg:col-span-3">Add at least one recipient above before sending.</p>
                        @endforelse
                    </div>
                </form>

                <div class="mt-5 flex flex-col gap-4">
                    @forelse ($reports as $report)
                        <article id="report-{{ $report->id }}" class="border border-line bg-panel p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-3">
                                <label class="flex cursor-pointer items-start gap-3">
                                    <input
                                        form="send-bug-reports-form"
                                        type="checkbox"
                                        name="report_ids[]"
                                        value="{{ $report->id }}"
                                        class="mt-1 accent-ink"
                                    >
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-ink">{{ $report->test_case_id }}</span>
                                            <span class="border border-bug/40 bg-bug-soft px-2 py-0.5 text-[11px] font-medium text-bug">{{ $report->status }}</span>
                                            @if ($report->environment)
                                                <span class="border border-line bg-paper px-2 py-0.5 text-[11px] uppercase text-muted">{{ $report->environment }}</span>
                                            @endif
                                            @if ($report->wasSent())
                                                <span class="border border-fix/40 bg-fix-soft px-2 py-0.5 text-[11px] text-fix">Sent {{ $report->sent_at->format('Y-m-d H:i') }}</span>
                                            @else
                                                <span class="border border-line bg-paper px-2 py-0.5 text-[11px] text-muted">Unsent</span>
                                            @endif
                                        </div>
                                        <h3 class="mt-1 font-serif text-xl text-ink">{{ $report->module_feature }}</h3>
                                        @if ($report->page_link)
                                            <p class="mt-1 break-all font-mono text-xs text-muted">{{ $report->page_link }}</p>
                                        @endif
                                    </div>
                                </label>
                                <form method="POST" action="{{ route('bug-reports.destroy', $report, absolute: false) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer border border-line bg-paper px-2.5 py-1 text-xs text-muted transition hover:border-warn hover:text-warn">
                                        Delete
                                    </button>
                                </form>
                            </div>

                            <div class="mt-3 grid gap-3 text-sm md:grid-cols-2">
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Description</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->description ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Conclusion</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->conclusion ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Test Procedure</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->test_procedure ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Remarks</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->remarks ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Expected Result</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->expected_result ?: '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-[0.12em] text-muted">Actual Result</p>
                                    <p class="mt-1 whitespace-pre-line text-ink">{{ $report->actual_result ?: '—' }}</p>
                                </div>
                            </div>

                            <p class="mt-3 text-xs text-muted">
                                Tester: {{ $report->tester ?: '—' }}
                                · Date: {{ $report->test_date?->format('Y-m-d') ?: '—' }}
                            </p>
                        </article>
                    @empty
                        <p class="border border-dashed border-line bg-panel px-4 py-8 text-center text-sm text-muted">No bug reports yet. Create one using the form above.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
@endsection
