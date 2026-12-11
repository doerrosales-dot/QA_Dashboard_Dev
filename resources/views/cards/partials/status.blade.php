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
        <p class="mt-1 text-muted">These cards stand in for a Northline field-service board. Connect a Trello API key and a read-only token to load live cards labeled bug or bugfix.</p>
    </div>
@endif

@if (! empty($truncated))
    <p class="text-sm text-muted">Trello search stopped at 100 cards for a label, so an older match can be missing from this desk.</p>
@endif
