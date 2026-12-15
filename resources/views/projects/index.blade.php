@extends('layouts.ledger')

@section('title', 'Project List')

@section('content')
    @include('cards.partials.header', [
        'source' => $snapshot['source'],
        'error' => $snapshot['error'],
        'fetchedAt' => $snapshot['fetched_at'],
        'filters' => $filters,
        'boardName' => $snapshot['board_name'] ?? null,
        'deskCopy' => ! empty($snapshot['board_name'])
            ? 'Project cards on '.$snapshot['board_name'].' (Type: Marketplaces, PS & SWP, or GO Green — excluding bugs).'
            : 'Project cards on the DevdenPH Scrum Board (Type: Marketplaces, PS & SWP, or GO Green — excluding bugs).',
        'syncReturn' => 'projects',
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
        <dl class="grid grid-cols-2 gap-px overflow-hidden border border-line bg-line sm:grid-cols-3">
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Projects</dt>
                <dd class="mt-1 font-serif text-3xl">{{ $stats['total'] }}</dd>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Overdue</dt>
                <dd class="mt-1 font-serif text-3xl {{ $stats['overdue'] > 0 ? 'text-warn' : '' }}">
                    <a href="{{ route('projects.index', $filters->query(['due' => 'overdue']), false) }}">{{ $stats['overdue'] }}</a>
                </dd>
            </div>
            <div class="bg-panel px-4 py-3">
                <dt class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Unassigned</dt>
                <dd class="mt-1 font-serif text-3xl">{{ $stats['unassigned'] }}</dd>
            </div>
        </dl>

        @if ($stats['unassigned'] > 0)
            <p class="text-sm text-muted">{{ $stats['unassigned'] }} {{ $stats['unassigned'] === 1 ? 'project is' : 'projects are' }} unassigned.</p>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <details class="border border-line bg-panel lg:hidden" @if ($filters->isActive()) open @endif>
                <summary class="cursor-pointer px-4 py-3 text-sm font-medium">Filters</summary>
                <div class="border-t border-line px-4 py-4">
                    @include('cards.partials.filters', ['idPrefix' => 'drawer', 'desk' => 'projects'])
                </div>
            </details>

            <aside class="sticky top-4 hidden border border-line bg-panel p-4 lg:block">
                @include('cards.partials.filters', ['idPrefix' => 'desk', 'desk' => 'projects'])
            </aside>

            <section class="flex flex-col gap-3">
                <p class="text-sm text-muted">Showing {{ count($cards) }} of {{ $stats['total'] }}</p>
                <ul class="divide-y divide-line border border-line bg-panel">
                    @forelse ($cards as $card)
                        <li>
                            @include('cards.partials.row', [
                                'card' => $card,
                                'filters' => $filters,
                                'fromDesk' => 'projects',
                            ])
                        </li>
                    @empty
                        <li class="flex flex-col items-start gap-3 px-5 py-12">
                            @if ($snapshot['error'])
                                <p class="font-serif text-2xl">No projects loaded</p>
                                <p class="max-w-md text-sm leading-6 text-muted">Sync again after the Trello key and token are accepted.</p>
                            @elseif ($filters->isActive())
                                <p class="font-serif text-2xl">Nothing in this slice</p>
                                <p class="max-w-md text-sm leading-6 text-muted">No projects match these filters.</p>
                                <a href="{{ route('projects.index', absolute: false) }}" class="text-sm underline underline-offset-4">Clear filters</a>
                            @else
                                <p class="font-serif text-2xl">No project cards</p>
                                <p class="max-w-md text-sm leading-6 text-muted">None of the open cards use Type Marketplaces, PS &amp; SWP: Frontend, PS &amp; SWP: Back-end, or GO Green without a bug or bugfix label.</p>
                            @endif
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
        @endif
    </main>
@endsection
