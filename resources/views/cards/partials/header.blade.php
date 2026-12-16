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
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA desk</p>
                <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                <p class="mt-3 text-sm leading-6 text-muted">
                    {{ $deskCopy ?? (! empty($boardName)
                        ? 'Bug and bugfix cards on '.$boardName.'.'
                        : 'Bug and bugfix cards on the DevdenPH Scrum Board.') }}
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-muted">
                {{ \App\Support\DeskActor::name() }}
                <span class="text-muted/70">·</span>
                {{ \App\Support\DeskActor::role() }}
                <span class="mx-1 text-muted/50">|</span>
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
            @include('cards.partials.sync', [
                'filters' => $filters,
                'card' => $card ?? null,
                'syncReturn' => $syncReturn ?? 'cards',
            ])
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
