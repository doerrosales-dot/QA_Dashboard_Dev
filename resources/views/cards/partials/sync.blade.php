<form method="POST" action="{{ route('syncs.store', absolute: false) }}">
    @csrf
    <input type="hidden" name="return" value="{{ $syncReturn ?? 'cards' }}">
    @if ($filters->tag !== 'all')
        <input type="hidden" name="tag" value="{{ $filters->tag }}">
    @endif
    @if ($filters->board !== '')
        <input type="hidden" name="board" value="{{ $filters->board }}">
    @endif
    @if ($filters->list !== '')
        <input type="hidden" name="list" value="{{ $filters->list }}">
    @endif
    @if ($filters->q !== '')
        <input type="hidden" name="q" value="{{ $filters->q }}">
    @endif
    @if ($filters->sort !== 'activity')
        <input type="hidden" name="sort" value="{{ $filters->sort }}">
    @endif
    @if ($filters->due !== 'any')
        <input type="hidden" name="due" value="{{ $filters->due }}">
    @endif
    @isset($card)
        <input type="hidden" name="card" value="{{ $card['id'] }}">
    @endisset
    <button type="submit" class="bg-ink px-3 py-2 text-sm font-medium text-paper focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
        Sync
    </button>
</form>
