@if (session('status'))
    <div class="border border-line bg-panel px-4 py-3 text-sm text-ink" role="status">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="border border-warn bg-panel px-4 py-3 text-sm text-warn" role="alert">
        {{ $errors->first() }}
    </div>
@endif

@if ($error)
    <div class="border border-warn bg-panel px-4 py-3 text-sm leading-6" role="alert">
        <p class="font-medium text-warn">Could not load Trello</p>
        <p class="mt-1 text-ink">{{ $error }}</p>
    </div>
@elseif ($source === 'sample')
    <div class="border border-line bg-panel px-4 py-3 text-sm leading-6">
        <p class="font-medium">Sample board</p>
        <p class="mt-1 text-muted">These cards stand in until Trello accepts the key and token. Live cards come from the <a href="https://trello.com/b/5oj0clmi/devdenph-scrum-board" class="font-medium text-ink underline underline-offset-4">DevdenPH Scrum Board</a>, and only its open bug and bugfix cards are listed.</p>
    </div>
@endif
