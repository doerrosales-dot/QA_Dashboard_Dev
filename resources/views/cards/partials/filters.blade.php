@php($prefix = $idPrefix ?? 'filters')
<div class="flex flex-col gap-4">
    <div class="flex flex-col gap-2">
        <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Label</p>
        <div class="flex flex-wrap gap-2">
            @foreach (['all' => 'All labels', 'bug' => 'Bug', 'bugfix' => 'Bugfix'] as $value => $label)
                <a
                    href="{{ route('cards.index', $filters->query(['tag' => $value]), false) }}"
                    @if ($filters->tag === $value) aria-current="page" @endif
                    class="px-2.5 py-1 text-sm {{ $filters->tag === $value ? 'bg-ink text-paper' : 'border border-line text-ink' }}"
                >{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('cards.index', absolute: false) }}" class="flex flex-col gap-3">
        @if ($filters->tag !== 'all')
            <input type="hidden" name="tag" value="{{ $filters->tag }}">
        @endif

        <div class="flex flex-col gap-1">
            <label for="{{ $prefix }}-q" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Search</label>
            <input id="{{ $prefix }}-q" name="q" value="{{ $filters->q }}" maxlength="120" placeholder="Title, description, person" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
        </div>

        <div class="flex flex-col gap-1">
            <label for="{{ $prefix }}-board" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Board</label>
            <select id="{{ $prefix }}-board" name="board" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                <option value="">All boards</option>
                @foreach ($boards as $board)
                    <option value="{{ $board['id'] }}" @selected($filters->board === $board['id'])>{{ $board['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label for="{{ $prefix }}-list" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">List</label>
            <select id="{{ $prefix }}-list" name="list" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                <option value="">All lists</option>
                @foreach ($lists as $list)
                    <option value="{{ $list['id'] }}" @selected($filters->list === $list['id'])>{{ $list['name'] }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label for="{{ $prefix }}-due" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Due</label>
            <select id="{{ $prefix }}-due" name="due" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                @foreach (['any' => 'Any due date', 'overdue' => 'Overdue', 'upcoming' => 'Upcoming', 'met' => 'Due date met', 'none' => 'No due date'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters->due === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1">
            <label for="{{ $prefix }}-sort" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Sort</label>
            <select id="{{ $prefix }}-sort" name="sort" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                @foreach (['activity' => 'Latest activity', 'due' => 'Due date', 'name' => 'Name'] as $value => $label)
                    <option value="{{ $value }}" @selected($filters->sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="border border-ink px-3 py-2 text-sm font-medium focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">Apply</button>
            @if ($filters->isActive())
                <a href="{{ route('cards.index', absolute: false) }}" class="text-sm text-muted underline underline-offset-4">Clear</a>
            @endif
        </div>
    </form>

    <p class="text-xs leading-5 text-muted">A label counts when its name is bug, bugs, bugfix, bug fix, or bug-fix.</p>
</div>
