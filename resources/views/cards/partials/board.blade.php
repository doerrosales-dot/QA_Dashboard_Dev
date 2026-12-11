<form method="POST" action="{{ route('boards.store', absolute: false) }}" class="flex flex-col gap-3">
    @csrf
    <div class="flex flex-col gap-1">
        <label for="board-link" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Board link</label>
        <input id="board-link" name="board" value="{{ old('board') }}" maxlength="300" required placeholder="https://trello.com/b/abcdefgh/board-name" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
    </div>
    <button type="submit" class="self-start bg-ink px-3 py-2 text-sm font-medium text-paper focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">Open board</button>
</form>
