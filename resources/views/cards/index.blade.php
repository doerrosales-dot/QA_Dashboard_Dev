@extends('layouts.ledger')

@section('title', 'Open cards')

@section('content')
    @include('cards.partials.header', [
        'source' => $snapshot['source'],
        'error' => $snapshot['error'],
        'fetchedAt' => $snapshot['fetched_at'],
        'filters' => $filters,
        'boardName' => $snapshot['board_name'] ?? null,
    ])

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @include('cards.partials.status', [
            'source' => $snapshot['source'],
            'error' => $snapshot['error'],
        ])

        @if ($snapshot['needs_board'] ?? false)
            <section class="border border-line bg-panel px-4 py-4 sm:px-5">
                <h2 class="font-serif text-2xl">Board not configured</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-muted">Set <code class="text-ink">TRELLO_BOARD_ID</code> to the pinned DevdenPH Scrum Board id (<code class="text-ink">5oj0clmi</code>). Only that board is loaded.</p>
            </section>
        @else
        @php
            $openBugWork = $stats['bugs'] + $stats['fixes'];
            $completionRate = $openBugWork > 0 ? (int) round(($stats['fixes'] / $openBugWork) * 100) : null;
        @endphp
        <dl class="grid grid-cols-2 gap-px overflow-hidden border border-line bg-line sm:grid-cols-3 lg:grid-cols-5">
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Open cards</dt>
                <dd class="mt-1 font-serif text-3xl">{{ $stats['total'] }}</dd>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Bugs</dt>
                <dd class="mt-1 font-serif text-3xl text-bug">
                    <a href="{{ route('cards.index', $filters->query(['tag' => 'bug']), false) }}">{{ $stats['bugs'] }}</a>
                </dd>
                <p class="mt-1 text-xs text-muted">{{ $stats['bugs'] }} open {{ $stats['bugs'] === 1 ? 'bug' : 'bugs' }}</p>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Bugfixes</dt>
                <dd class="mt-1 font-serif text-3xl text-fix">
                    <a href="{{ route('cards.index', $filters->query(['tag' => 'bugfix']), false) }}">{{ $stats['fixes'] }}</a>
                </dd>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Completion</dt>
                <dd class="mt-1 font-serif text-3xl {{ $completionRate === null ? 'text-muted' : 'text-fix' }}">
                    {{ $completionRate === null ? '—' : $completionRate.'%' }}
                </dd>
                <p class="mt-1 text-xs text-muted">Bugfixes ÷ (bugs + bugfixes)</p>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Overdue</dt>
                <dd class="mt-1 font-serif text-3xl {{ $stats['overdue'] > 0 ? 'text-warn' : '' }}">
                    <a href="{{ route('cards.index', $filters->query(['due' => 'overdue']), false) }}">{{ $stats['overdue'] }}</a>
                </dd>
            </div>
        </dl>

        @if ($stats['unassigned'] > 0)
            <p class="text-sm text-muted">{{ $stats['unassigned'] }} {{ $stats['unassigned'] === 1 ? 'card is' : 'cards are' }} unassigned.</p>
        @endif

        @include('cards.partials.trend', ['trend' => $trend, 'filters' => $filters])

        <div class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <details class="border border-line bg-panel lg:hidden" @if ($filters->isActive()) open @endif>
                <summary class="cursor-pointer px-4 py-3 text-sm font-medium">Filters</summary>
                <div class="border-t border-line px-4 py-4">
                    @include('cards.partials.filters', ['idPrefix' => 'drawer'])
                </div>
            </details>

            <aside class="sticky top-4 hidden border border-line bg-panel p-4 lg:block">
                @include('cards.partials.filters', ['idPrefix' => 'desk'])
            </aside>

            <section class="flex flex-col gap-3">
                <p class="text-sm text-muted">Showing {{ count($cards) }} of {{ $stats['total'] }}</p>
                <ul class="divide-y divide-line border border-line bg-panel">
                    @forelse ($cards as $card)
                        <li>
                            @include('cards.partials.row', ['card' => $card, 'filters' => $filters])
                        </li>
                    @empty
                        <li class="flex flex-col items-start gap-3 px-5 py-12">
                            @if ($snapshot['error'])
                                <p class="font-serif text-2xl">No cards loaded</p>
                                <p class="max-w-md text-sm leading-6 text-muted">Sync again after the Trello key and token are accepted.</p>
                            @elseif ($filters->isActive())
                                <p class="font-serif text-2xl">Nothing in this slice</p>
                                <p class="max-w-md text-sm leading-6 text-muted">No cards match these filters.</p>
                                <a href="{{ route('cards.index', absolute: false) }}" class="text-sm underline underline-offset-4">Clear filters</a>
                            @else
                                <p class="font-serif text-2xl">No bug or bugfix cards</p>
                                <p class="max-w-md text-sm leading-6 text-muted">None of the open cards carry a bug or bugfix label.</p>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
        @endif
    </main>
@endsection
