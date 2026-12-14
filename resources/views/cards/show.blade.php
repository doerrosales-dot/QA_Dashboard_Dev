@extends('layouts.ledger')

@section('title', $card['name'] ?? 'Card')

@section('content')
    @include('cards.partials.header', [
        'source' => $source,
        'error' => $error,
        'fetchedAt' => null,
        'filters' => $filters,
        'card' => $card,
        'boardName' => is_array($card) ? ($card['board_name'] ?? null) : null,
        'deskCopy' => $deskCopy ?? null,
        'syncReturn' => $syncReturn ?? 'cards',
    ])

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @include('cards.partials.status', [
            'source' => $source,
            'error' => $error,
            'truncated' => false,
        ])

        <p>
            <a href="{{ route($filters->indexRoute(), $filters->query(), false) }}" class="text-sm text-muted underline underline-offset-4">
                {{ $filters->scope === 'projects' ? 'Back to project list' : 'Back to the desk' }}
            </a>
        </p>

        @if ($card)
            <article class="flex min-w-0 flex-col gap-6">
                <div class="flex flex-col gap-3">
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
                        <p class="text-xs text-muted">{{ $card['board_name'] }}</p>
                    </div>
                    <h1 class="font-serif text-4xl leading-tight tracking-tight">{{ $card['name'] }}</h1>
                </div>

                @include('cards.partials.lane', ['card' => $card])

                <div class="grid min-w-0 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div class="flex min-w-0 flex-col gap-8">
                    <section class="flex flex-col gap-3">
                        <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Description</h2>
                        @if ($card['html'] !== '')
                            <div class="markdown text-sm leading-6">{!! $card['html'] !!}</div>
                        @else
                            <p class="text-sm text-muted">This card has no description.</p>
                        @endif
                    </section>

                    @if ($card['checklists'] !== [])
                        <section class="flex flex-col gap-4">
                            <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Checklists</h2>
                            @foreach ($card['checklists'] as $checklist)
                                <div class="flex flex-col gap-2 border border-line bg-panel px-4 py-3">
                                    <h3 class="text-sm font-medium">{{ $checklist['name'] }}</h3>
                                    <ul class="flex flex-col gap-2">
                                        @foreach ($checklist['items'] as $item)
                                            <li class="flex gap-2 text-sm">
                                                <span class="mt-0.5 inline-flex size-4 shrink-0 items-center justify-center border text-[10px] {{ $item['complete'] ? 'border-fix bg-fix-soft text-fix' : 'border-line' }}" aria-hidden="true">{{ $item['complete'] ? '✓' : '' }}</span>
                                                <span class="{{ $item['complete'] ? 'text-muted line-through' : '' }}">{{ $item['name'] }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </section>
                    @endif

                    <section class="flex flex-col gap-3">
                        <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Comments</h2>

                        @if ($source === 'trello')
                            <form method="POST" action="{{ route('cards.comments.store', ['card' => $card['id']], false) }}" class="flex flex-col gap-3 border border-line bg-panel px-4 py-3">
                                @csrf
                                <label for="card-comment" class="text-sm font-medium">Add a comment</label>
                                <textarea id="card-comment" name="comment" rows="4" maxlength="16000" required placeholder="Write a note for this card" class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">{{ old('comment') }}</textarea>
                                @error('comment')
                                    <p class="text-sm text-warn" role="alert">{{ $message }}</p>
                                @enderror
                                <button type="submit" class="self-start bg-ink px-3 py-2 text-sm font-medium text-paper focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">Post comment</button>
                            </form>
                        @else
                            <p class="text-sm text-muted">Connect Trello to post comments on live cards.</p>
                        @endif

                        @if ($card['comments'] !== [])
                            <ul class="border-t border-line">
                                @foreach ($card['comments'] as $comment)
                                    <li class="flex flex-col gap-1 border-b border-line py-3">
                                        <p class="text-sm font-medium">{{ $comment['author'] }}</p>
                                        @if ($comment['at'])
                                            <p class="text-xs text-muted">{{ \App\Support\ChinaTime::format($comment['at']) }}</p>
                                        @endif
                                        <p class="whitespace-pre-wrap text-sm leading-6">{{ $comment['text'] }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @elseif ($source === 'trello')
                            <p class="text-sm text-muted">No comments yet.</p>
                        @endif
                    </section>
                </div>

                <aside class="flex flex-col gap-4 border border-line bg-panel p-4 lg:sticky lg:top-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">List</h2>
                        <p class="text-sm font-medium">{{ $card['list_name'] }}</p>
                        @if (($card['list_index'] ?? 0) > 0 && ($card['list_total'] ?? 0) > 0)
                            <p class="text-sm text-muted">Card {{ $card['list_index'] }} of {{ $card['list_total'] }} in this list</p>
                        @endif
                    </div>

                    <div class="flex flex-col gap-1">
                        <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">People</h2>
                        @if ($card['members'] === [])
                            <p class="text-sm">Unassigned</p>
                        @else
                            <ul class="flex flex-col gap-1 text-sm">
                                @foreach ($card['members'] as $member)
                                    <li>{{ $member['name'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="flex flex-col gap-1">
                        <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Due</h2>
                        @if ($card['overdue'])
                            <p class="text-sm text-warn">Overdue · {{ \App\Support\ChinaTime::format($card['due']) }}</p>
                        @elseif ($card['due_complete'])
                            <p class="text-sm">Due date met · {{ \App\Support\ChinaTime::format($card['due']) }}</p>
                        @elseif ($card['due'])
                            <p class="text-sm">{{ \App\Support\ChinaTime::format($card['due']) }}</p>
                        @else
                            <p class="text-sm text-muted">No due date</p>
                        @endif
                    </div>

                    @if ($card['last_activity'])
                        <div class="flex flex-col gap-1">
                            <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Last activity</h2>
                            <p class="text-sm">{{ \App\Support\ChinaTime::format($card['last_activity']) }}</p>
                        </div>
                    @endif

                    @if ($card['labels'] !== [])
                        <div class="flex flex-col gap-2">
                            <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Labels</h2>
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($card['labels'] as $label)
                                    <li class="border border-line px-2 py-0.5 text-xs">{{ $label['name'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($card['attachments'] !== [])
                        <div class="flex flex-col gap-2">
                            <h2 class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Attachments</h2>
                            <ul class="flex flex-col gap-2 text-sm">
                                @foreach ($card['attachments'] as $attachment)
                                    <li>
                                        <a href="{{ $attachment['url'] }}" rel="noopener noreferrer" target="_blank" class="underline underline-offset-4">{{ $attachment['name'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($card['url'])
                        <a href="{{ $card['url'] }}" rel="noopener noreferrer" target="_blank" class="bg-ink px-3 py-2 text-center text-sm font-medium text-paper">Open in Trello</a>
                    @endif
                </aside>
                </div>
            </article>
        @else
            <p class="font-serif text-2xl">This card could not be loaded.</p>
        @endif
    </main>
@endsection
