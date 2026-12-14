<article class="flex flex-col gap-3 px-4 py-4 sm:px-5">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($card['kinds'] as $kind)
            @php
                $kindClass = match ($kind) {
                    'bug' => 'bg-bug-soft text-bug',
                    'bugfix' => 'bg-fix-soft text-fix',
                    default => 'border border-line bg-paper text-ink',
                };
                $kindLabel = match ($kind) {
                    'bug' => 'Bug',
                    'bugfix' => 'Bugfix',
                    'task' => 'Task',
                    default => ucfirst((string) $kind),
                };
            @endphp
            <span class="px-2 py-0.5 text-xs font-medium uppercase tracking-[0.14em] {{ $kindClass }}">
                {{ $kindLabel }}
            </span>
        @endforeach
        @if (! empty($card['project_type']))
            <span class="border border-line bg-paper px-2 py-0.5 text-xs font-medium text-ink">
                {{ $card['project_type'] }}
            </span>
        @endif
        <p class="border border-line px-2 py-0.5 text-xs font-medium text-ink">{{ $card['list_name'] }}</p>
        @if (($card['list_index'] ?? 0) > 0 && ($card['list_total'] ?? 0) > 0)
            <p class="text-xs text-muted">Card {{ $card['list_index'] }} of {{ $card['list_total'] }}</p>
        @endif
    </div>

    <h2 class="font-serif text-2xl leading-tight">
        @php
            $showQuery = $filters->query();
            if (($fromDesk ?? null) === 'projects') {
                $showQuery['from'] = 'projects';
            }
        @endphp
        <a href="{{ route('cards.show', ['card' => $card['id']] + $showQuery, false) }}" class="underline decoration-transparent underline-offset-4 hover:decoration-current">
            {{ $card['name'] }}
        </a>
    </h2>

    @if ($card['excerpt'] !== '')
        <p class="text-sm leading-6 text-muted">{{ $card['excerpt'] }}</p>
    @endif

    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
        <p>
            @if ($card['members'] === [])
                Unassigned
            @else
                {{ collect($card['members'])->pluck('name')->join(', ') }}
            @endif
        </p>
        @if ($card['checklist_total'] > 0)
            <p>{{ $card['checklist_done'] }}/{{ $card['checklist_total'] }} checks</p>
        @endif
        @if ($card['comment_count'] > 0)
            <p>{{ $card['comment_count'] }} {{ $card['comment_count'] === 1 ? 'comment' : 'comments' }}</p>
        @endif
        @if ($card['overdue'])
            <p class="text-warn">Overdue · {{ \App\Support\ChinaTime::format($card['due']) }}</p>
        @elseif ($card['due_complete'])
            <p>Due date met</p>
        @elseif ($card['due'])
            <p>Due {{ \App\Support\ChinaTime::format($card['due']) }}</p>
        @endif
    </div>

    @php
        $otherLabels = array_values(array_filter($card['labels'], fn (array $label): bool => $label['kind'] === null));
    @endphp
    @if ($otherLabels !== [])
        <ul class="flex flex-wrap gap-2">
            @foreach ($otherLabels as $label)
                <li class="border border-line px-2 py-0.5 text-xs text-muted">{{ $label['name'] }}</li>
            @endforeach
        </ul>
    @endif
</article>
