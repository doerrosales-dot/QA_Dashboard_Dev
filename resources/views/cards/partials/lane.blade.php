@php
    $lists = is_array($card['board_lists'] ?? null) ? $card['board_lists'] : [];
    $listId = (string) ($card['list_id'] ?? '');
    $listName = (string) ($card['list_name'] ?? 'List');
    $index = (int) ($card['list_index'] ?? 0);
    $total = (int) ($card['list_total'] ?? 0);
@endphp

<section class="flex flex-col gap-3 border border-line bg-panel px-4 py-3" aria-label="Board list">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Board list</p>
        <p class="text-sm text-ink">
            <span class="font-medium">{{ $listName }}</span>
            @if ($index > 0 && $total > 0)
                <span class="text-muted">· card {{ $index }} of {{ $total }}</span>
            @endif
        </p>
    </div>

    @if ($lists !== [])
        <ol class="flex gap-1 overflow-x-auto pb-1">
            @foreach ($lists as $list)
                @php($current = (string) ($list['id'] ?? '') === $listId)
                <li class="shrink-0">
                    <span @if ($current) aria-current="true" @endif class="inline-block border px-2.5 py-1 text-xs {{ $current ? 'border-ink bg-ink text-paper' : 'border-line text-muted' }}">
                        {{ $list['name'] }}
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</section>
