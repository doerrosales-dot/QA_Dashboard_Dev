<header class="border-b border-line">
    <div class="mx-auto flex max-w-6xl flex-col gap-5 px-4 py-5 sm:px-6 md:flex-row md:items-end md:justify-between">
        <div class="max-w-xl">
            <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA desk</p>
            <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">Bug Ledger</a>
            <p class="mt-3 text-sm leading-6 text-muted">
                @if (! empty($boardName))
                    Bug and bugfix cards on {{ $boardName }}.
                @else
                    Bug and bugfix cards on the DevdenPH Scrum Board.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-muted">
                @if ($error)
                    Trello unavailable
                @elseif ($source === 'sample')
                    Sample board
                @elseif ($fetchedAt)
                    Live · {{ \App\Support\ChinaTime::format($fetchedAt) }}
                @else
                    Live from Trello
                @endif
            </p>
            @include('cards.partials.sync', ['filters' => $filters, 'card' => $card ?? null])
        </div>
    </div>
</header>
