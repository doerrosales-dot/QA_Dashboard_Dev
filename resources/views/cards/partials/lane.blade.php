@php
    $lists = is_array($card['board_lists'] ?? null) ? $card['board_lists'] : [];
    $listId = (string) ($card['list_id'] ?? '');
    $listName = (string) ($card['list_name'] ?? 'List');
    $index = (int) ($card['list_index'] ?? 0);
    $total = (int) ($card['list_total'] ?? 0);
@endphp

<section class="flex min-w-0 flex-col gap-2 border border-line bg-panel px-4 py-3" aria-label="Board list">
    <div class="flex min-w-0 flex-col gap-1">
        <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Board list</p>
        <p class="text-sm text-ink">
            <span class="font-medium">{{ $listName }}</span>
            @if ($index > 0 && $total > 0)
                <span class="text-muted">· card {{ $index }} of {{ $total }}</span>
            @endif
        </p>
    </div>

    @if ($lists !== [])
        <div class="min-w-0 overflow-x-auto overscroll-x-contain pb-1 [-webkit-overflow-scrolling:touch]">
            <ol class="flex w-max min-w-full gap-1">
                @foreach ($lists as $list)
                    @php($current = (string) ($list['id'] ?? '') === $listId)
                    <li class="shrink-0">
                        <span
                            @if ($current) aria-current="true" @endif
                            class="inline-block whitespace-nowrap border px-2.5 py-1 text-xs {{ $current ? 'border-ink bg-ink text-paper' : 'border-line text-muted' }}"
                        >{{ $list['name'] }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</section>
